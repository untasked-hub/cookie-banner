<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordConsentRequest;
use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Services\EmbedScriptGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class PublicConsentController extends Controller
{
    public function __construct(
        private readonly EmbedScriptGenerator $scriptGenerator,
    ) {}

    public function embed(Request $request, string $publicKey): Response
    {
        $site = CookieSite::query()->where('public_key', $publicKey)->firstOrFail();
        $consentUrl = $request->getSchemeAndHttpHost().'/api/consent/'.$site->public_key;

        $legacy = $request->getQueryString() !== EmbedScriptGenerator::CURRENT_QUERY;
        $js = $this->scriptGenerator->generate($site, $consentUrl, $legacy);

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => $legacy ? 'public, max-age=60' : 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function options(): Response
    {
        return response('', 204, [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Accept',
        ]);
    }

    public function ping(Request $request, string $publicKey): JsonResponse
    {
        $site = CookieSite::query()->where('public_key', $publicKey)->firstOrFail();
        $request->validate(['path' => ['nullable', 'string', 'max:255']]);

        $site->update(['install_ping_at' => now()]);

        return response()->json(['ok' => true], 201, [
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function store(RecordConsentRequest $request, string $publicKey): JsonResponse
    {
        $site = CookieSite::query()->where('public_key', $publicKey)->firstOrFail();
        $validated = $request->validated();

        // Older clients omit the version. Current embeds report the version they rendered.
        $version = (int) ($validated['consent_version'] ?? $site->consent_version);
        $config = $site->toEmbedConfig();
        if ($version !== $site->consent_version) {
            $snapshot = $version < $site->consent_version
                ? $site->snapshots()->where('version', $version)->first()
                : null;
            if ($snapshot === null) {
                throw ValidationException::withMessages([
                    'consent_version' => 'This banner version is not available for this site.',
                ]);
            }

            $config = $snapshot->config;
        }

        $allKeys = collect($config['categories'])
            ->pluck('key')
            ->filter()
            ->values()
            ->all();

        $requiredKeys = collect($config['categories'])
            ->filter(fn (array $cat) => (bool) ($cat['required'] ?? false))
            ->pluck('key')
            ->values()
            ->all();

        $accepted = array_values(array_unique(array_merge(
            $requiredKeys,
            array_intersect($validated['accepted_categories'], $allKeys),
        )));
        $rejected = array_values(array_diff($allKeys, $accepted));

        $ip = $request->ip() ?? '0.0.0.0';
        $ua = substr((string) $request->userAgent(), 0, 120);
        $visitorHash = hash('sha256', $site->public_key.'|'.$ip.'|'.$ua.'|'.now()->format('Y-m-d'));

        $event = ConsentEvent::query()->create([
            'cookie_site_id' => $site->id,
            'action' => $validated['action'],
            'accepted_categories' => $accepted,
            'rejected_categories' => $rejected,
            'compliance_mode' => $config['complianceMode'],
            'device_type' => $validated['device_type'] ?? 'desktop',
            'country_code' => $validated['country_code'] ?? null,
            'page_path' => $validated['page_path'] ?? '/',
            'visitor_hash' => $visitorHash,
            'consent_version' => $version,
        ]);

        $payload = [
            'ok' => true,
            'event_id' => $event->id,
            'accepted_categories' => $accepted,
        ];

        return response()->json($payload, 201, [
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
