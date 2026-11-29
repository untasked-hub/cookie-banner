<?php

namespace App\Services;

use App\Models\CookieSite;
use DOMDocument;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

class InstallVerifier
{
    private const BODY_LIMIT = 512 * 1024;

    public function __construct(private readonly EmbedScriptGenerator $scriptGenerator) {}

    public function verify(CookieSite $site): array
    {
        $httpStatus = null;

        try {
            if (! $this->isHostname($site->domain)) {
                throw new RuntimeException('The site must have a public hostname.');
            }

            $response = $this->fetch('https://'.$site->domain);

            $httpStatus = $response->status();
            $status = 'error';
            $detail = 'HTTP '.$httpStatus;

            if ($response->successful() || $response->redirect()) {
                $body = $response->toPsrResponse()->getBody();
                $body->rewind();
                $html = $body->read(self::BODY_LIMIT);
                $path = '/embed/'.$site->public_key.'.js';
                $status = 'snippet_missing';

                if (str_contains($html, $path)) {
                    [$status, $detail, $httpStatus] = $this->verifyEmbed($site, $html, $path, $httpStatus);
                }
            }
        } catch (ConnectionException $exception) {
            $status = 'unreachable';
            $detail = $this->exceptionDetail($exception);
        } catch (Throwable $exception) {
            $status = 'error';
            $detail = $this->exceptionDetail($exception);
        }

        $site->fill([
            'install_check_at' => now(),
            'install_check_http_status' => $httpStatus,
            'install_check_status' => $status,
            'install_check_detail' => $detail,
        ]);

        try {
            $site->save();
        } catch (Throwable $exception) {
            report($exception);

            $site->fill([
                'install_check_status' => 'error',
                'install_check_detail' => 'Could not save the installation check.',
            ]);
        }

        return $site->installVerification();
    }

    private function verifyEmbed(CookieSite $site, string $html, string $path, int $httpStatus): array
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $url = '';
        $integrity = '';

        foreach ($document->getElementsByTagName('script') as $script) {
            $src = trim($script->getAttribute('src'));
            if (str_ends_with($src, $path)) {
                $url = $src;
                $integrity = $script->getAttribute('integrity');
                break;
            }
        }

        $parts = parse_url($url);

        if (strtolower($parts['scheme'] ?? '') !== 'https'
            || ! $this->isHostname($parts['host'] ?? '')
            || isset($parts['user']) || isset($parts['pass'])
            || ($parts['port'] ?? 443) !== 443
            || ! str_ends_with($parts['path'] ?? '', $path)
            || isset($parts['query']) || isset($parts['fragment'])) {
            return ['error', 'Could not parse the embed script URL.', $httpStatus];
        }

        try {
            $embed = $this->fetch($url);
        } catch (ConnectionException $exception) {
            return ['embed_unreachable', $this->exceptionDetail($exception), $httpStatus];
        }

        // Once the embed responds, record its HTTP status in place of the page status.
        $httpStatus = $embed->status();
        if (! $embed->successful()) {
            return ['embed_unreachable', 'Embed responded with HTTP '.$httpStatus, $httpStatus];
        }

        $body = $embed->toPsrResponse()->getBody();
        $body->rewind();
        // Ignore closing delimiters inside JSON strings.
        $pattern = <<<'REGEX'
        ~\bvar\s+CONFIG\s*=\s*(\{(?:"(?:[^"\\]++|\\.)*+"|[^"}]++|}(?!\s*;))*+})\s*;~s
        REGEX;
        preg_match($pattern, $body->read(self::BODY_LIMIT), $match);
        $config = json_decode($match[1] ?? '', true);

        if (($config['publicKey'] ?? null) !== $site->public_key
            || ($config['consentVersion'] ?? null) !== (int) $site->consent_version) {
            return ['config_mismatch', 'The embed script loaded but does not match the published configuration.', $httpStatus];
        }

        $origin = strtolower($parts['scheme']).'://'.strtolower($parts['host']);
        if ($integrity !== 'sha384-'.$this->scriptGenerator->sriHash($site, $origin)) {
            return ['stale_snippet', 'Your published snippet is missing or has an outdated integrity hash. Re-copy the embed tag from the studio.', $httpStatus];
        }

        return ['snippet_found', 'HTTP '.$httpStatus, $httpStatus];
    }

    private function fetch(string $url): Response
    {
        return Http::timeout(10)
            ->withUserAgent('CookieBanner-InstallCheck/1.0')
            ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https', 'http']]])
            ->setHandler($this->publicHostHandler())
            ->get($url);
    }

    private function publicHostHandler(): callable
    {
        $deadline = microtime(true) + 10;

        return function (RequestInterface $request, array $options) use ($deadline) {
            $uri = $request->getUri();
            $host = $uri->getHost();
            $port = $uri->getScheme() === 'https' ? 443 : 80;

            if (! $this->isHostname($host) || $uri->getUserInfo() !== '' || ($uri->getPort() ?? $port) !== $port) {
                throw new RuntimeException('Verification can only follow redirects to public web hosts.');
            }

            $records = @dns_get_record($host.'.', DNS_A | DNS_AAAA);
            if (! $records) {
                throw new ConnectionException('Could not resolve the site hostname.');
            }

            // Pin the address cURL uses after validation, including on each redirect.
            $addresses = [];
            foreach ($records as $record) {
                $ip = $record['ip'] ?? $record['ipv6'] ?? null;
                if ($ip === null) {
                    continue;
                }

                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)
                    || IpUtils::checkIp($ip, ['224.0.0.0/4', 'ff00::/8', '64:ff9b::/96', '64:ff9b:1::/48'])) {
                    throw new RuntimeException('Verification requires a publicly routable address.');
                }

                $addresses[] = isset($record['ipv6']) ? '['.$ip.']' : $ip;
            }

            if ($addresses === []) {
                throw new ConnectionException('Could not resolve the site hostname.');
            }

            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                throw new ConnectionException('The installation check timed out.');
            }

            $options['timeout'] = $remaining;
            $options['proxy'] = '';
            $options['curl'][CURLOPT_RESOLVE] = [$host.':'.$port.':'.implode(',', $addresses)];
            $options['curl'][CURLOPT_FRESH_CONNECT] = true;

            $prefix = Utils::streamFor('');
            $options['sink'] = FnStream::decorate($prefix, [
                'write' => static function (string $chunk) use ($prefix): int {
                    $remaining = self::BODY_LIMIT - $prefix->tell();
                    if ($remaining > 0) {
                        $prefix->write(substr($chunk, 0, $remaining));
                    }

                    return strlen($chunk);
                },
            ]);

            return (new CurlHandler)($request, $options);
        };
    }

    private function isHostname(string $host): bool
    {
        return preg_match('/^(?=.{4,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/iD', $host) === 1;
    }

    private function exceptionDetail(Throwable $exception): string
    {
        $message = preg_replace('~https?://\S+~i', '[URL]', $exception->getMessage());

        return mb_substr(trim($message ?? '') ?: 'The installation check failed.', 0, 255);
    }
}
