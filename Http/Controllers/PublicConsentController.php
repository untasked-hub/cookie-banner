<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordConsentRequest;
use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Services\ConsentAnalyticsService;
use App\Services\EmbedScriptGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicConsentController extends Controller
{
    public function __construct(
        private readonly EmbedScriptGenerator $scriptGenerator,
        private readonly ConsentAnalyticsService $analyticsService,
    ) {}

    public function embed(Request $request, string $publicKey): Response
    {
        $site = $this->resolveSite($publicKey);
        $consentUrl = $request->getSchemeAndHttpHost().'/api/consent/'.$site->public_key;

        $js = $this->scriptGenerator->generate($site, $consentUrl);

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=60',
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

    public function store(RecordConsentRequest $request, string $publicKey): JsonResponse
    {
        $site = $this->resolveSite($publicKey);
        $validated = $request->validated();

        $allKeys = collect($site->categories ?? [])
            ->pluck('key')
            ->filter()
            ->values()
            ->all();

        $requiredKeys = collect($site->categories ?? [])
            ->filter(fn (array $cat) => (bool) ($cat['required'] ?? false))
            ->pluck('key')
            ->values()
            ->all();

        $accepted = array_values(array_unique(array_merge($requiredKeys, $validated['accepted_categories'])));
        $rejected = $validated['rejected_categories'] ?? array_values(array_diff($allKeys, $accepted));

        $ip = $request->ip() ?? '0.0.0.0';
        $ua = substr((string) $request->userAgent(), 0, 120);
        $visitorHash = hash('sha256', $site->public_key.'|'.$ip.'|'.$ua.'|'.now()->format('Y-m-d'));

        $event = ConsentEvent::query()->create([
            'cookie_site_id' => $site->id,
            'action' => $validated['action'],
            'accepted_categories' => $accepted,
            'rejected_categories' => $rejected,
            'compliance_mode' => $site->compliance_mode,
            'device_type' => $validated['device_type'] ?? 'desktop',
            'country_code' => $validated['country_code'] ?? null,
            'page_path' => $validated['page_path'] ?? '/',
            'visitor_hash' => $visitorHash,
            'consent_version' => $site->consent_version,
        ]);

        $payload = [
            'ok' => true,
            'event_id' => $event->id,
            'accepted_categories' => $accepted,
        ];

        if ($request->boolean('with_analytics')) {
            $payload['analytics'] = $this->analyticsService->summarize($site);
        }

        return response()->json($payload, 201, [
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /**
     * Look a banner up by public key. The ".js" suffix is accepted so the same
     * embed path works even if a site is registered with the extension.
     */
    private function resolveSite(string $publicKey): CookieSite
    {
        $key = str_ends_with($publicKey, '.js')
            ? substr($publicKey, 0, -3)
            : $publicKey;

        return CookieSite::query()->where('public_key', $key)->firstOrFail();
    }
}
