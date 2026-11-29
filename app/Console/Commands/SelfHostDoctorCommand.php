<?php

namespace App\Console\Commands;

use App\Services\SelfHostDoctor;
use Illuminate\Console\Command;

class SelfHostDoctorCommand extends Command
{
    protected $signature = 'cookiebanner:doctor {--json : Output JSON}';

    protected $description = 'Check the health of a self-hosted CookieBanner installation';

    public function handle(SelfHostDoctor $doctor): int
    {
        $report = $doctor->report();

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
        } else {
            $this->table(['Check', 'Status', 'Detail'], array_map(
                fn (array $check) => [$check['label'], strtoupper($check['status']), $check['detail']],
                $report['checks'],
            ));
            $this->line($report['ok'] ? 'Overall: PASS' : 'Overall: FAIL');
        }

        return $report['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
