<?php

namespace App\Services;

use App\Models\CookieSite;
use Illuminate\Console\OutputStyle;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PDO;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

class SelfHostDoctor
{
    public function report(bool $runEmbedCheck = true): array
    {
        $checks = $this->checks($runEmbedCheck);

        return [
            'ok' => ! in_array('fail', array_column($checks, 'status'), true),
            'checks' => $checks,
        ];
    }

    /** @return list<array{key: string, label: string, status: 'pass'|'warn'|'fail', detail: string}> */
    public function checks(bool $runEmbedCheck = true): array
    {
        $key = trim((string) config('app.key'));
        $keyConfigured = ! in_array($key, ['', 'base64:...', 'base64:'], true);
        $url = (string) config('app.url');
        $parts = filter_var($url, FILTER_VALIDATE_URL) ? parse_url($url) : [];
        $validUrl = in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && isset($parts['host'])
            && ! array_intersect_key($parts, array_flip(['user', 'pass', 'query', 'fragment']));

        try {
            $site = CookieSite::query()->where('is_demo', false)->orderBy('id')->first();
            $siteAvailable = true;
        } catch (Throwable) {
            $site = null;
            $siteAvailable = false;
        }

        [$urlStatus, $urlDetail] = match (true) {
            ! $validUrl => ['fail', 'Set APP_URL to a valid HTTP or HTTPS base URL.'],
            ! $siteAvailable => ['warn', 'Could not look up the primary site.'],
            $site === null => ['warn', 'No site configured yet.'],
            strcasecmp($parts['host'], $site->domain) !== 0 => ['warn', 'APP_URL host differs from the primary site domain.'],
            default => ['pass', 'APP_URL host matches the primary site domain.'],
        };

        return [
            $this->result('app_key', 'APP_KEY', $keyConfigured ? 'pass' : 'fail',
                $keyConfigured ? 'Application key is set.' : 'Set a generated application key.'),
            $this->result('database', 'Database', ...$this->database()),
            $this->result('migrations', 'Migrations', ...$this->migrations()),
            $this->result('storage', 'Storage', ...$this->storage()),
            $this->result('app_url', 'APP_URL', $urlStatus, $urlDetail),
            $this->result('embed_script', 'Embed script URL', ...$this->embed($validUrl ? $url : null, $site, $runEmbedCheck)),
        ];
    }

    private function database(): array
    {
        try {
            $pdo = DB::connection()->getPdo();
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $pdo->query('SELECT 1');

            return ['pass', "Connected using {$driver}."];
        } catch (Throwable) {
            return ['fail', 'Could not run SELECT 1 on the configured database.'];
        }
    }

    private function migrations(): array
    {
        $output = new BufferedOutput;

        try {
            $command = Artisan::all()['migrate:status'];
            $input = new ArrayInput(['--pending' => null]);
            $input->setInteractive(false);
            $exitCode = $command->run($input, new OutputStyle($input, $output));
            $status = $output->fetch();

            if ($exitCode === 0) {
                return str_contains($status, 'No pending migrations')
                    ? ['pass', 'No pending migrations.']
                    : ['fail', 'Pending migrations found. Run php artisan migrate.'];
            }

            if (str_contains($status, 'Migration table not found')) {
                return ['fail', 'Migration table not found. Run php artisan migrate.'];
            }
        } catch (Throwable) {
            // Connection errors may contain credentials or other sensitive configuration.
        }

        return ['fail', 'Could not run php artisan migrate:status.'];
    }

    private function storage(): array
    {
        $paths = [
            'storage/framework' => storage_path('framework'),
            'storage/logs' => storage_path('logs'),
            'public disk root' => config('filesystems.disks.public.root'),
        ];

        $unwritable = array_filter($paths, fn ($path) => ! is_string($path) || ! is_dir($path) || ! is_writable($path));

        return $unwritable === []
            ? ['pass', 'Framework, logs, and public disk directories are writable.']
            : ['fail', 'Missing or unwritable directories: '.implode(', ', array_keys($unwritable)).'.'];
    }

    private function embed(?string $url, ?CookieSite $site, bool $runEmbedCheck): array
    {
        if ($url === null) {
            return ['fail', 'Set a valid APP_URL before checking the embed script.'];
        }

        if ($site === null || ! $runEmbedCheck) {
            return ['warn', $site === null ? 'No primary site available to check.' : 'Embed HTTP check was skipped.'];
        }

        try {
            $status = Http::connectTimeout(3)->timeout(3)->withoutRedirecting()
                ->head(rtrim($url, '/').'/embed/'.rawurlencode($site->public_key).'.js')->status();

            return [$status === 200 ? 'pass' : 'warn', "Embed script responded with HTTP {$status}."];
        } catch (Throwable) {
            return ['fail', 'Could not reach the embed script at APP_URL.'];
        }
    }

    private function result(string $key, string $label, string $status, string $detail): array
    {
        return compact('key', 'label', 'status', 'detail');
    }
}
