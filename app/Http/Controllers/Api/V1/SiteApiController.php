<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CookieSite;
use App\Models\User;
use App\Rules\DomainHost;
use App\Services\ConsentAnalyticsService;
use App\Services\ConsentEventExportService;
use App\Services\EmbedScriptGenerator;
use App\Services\InstallVerifier;
use App\Services\SiteOnboardingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class SiteApiController extends Controller
{
    public function __construct(
        private readonly SiteOnboardingService $onboarding,
        private readonly ConsentAnalyticsService $analytics,
        private readonly InstallVerifier $installVerifier,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $origin = $request->getSchemeAndHttpHost();

        return response()->json([
            'ok' => true,
            'sites' => $user->cookieSites()->orderByDesc('id')->get()
                ->map(fn (CookieSite $site) => $this->summary($site, $origin))
                ->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'min:3', 'max:255', new DomainHost($this->onboarding)],
            'name' => ['nullable', 'string', 'min:2', 'max:120'],
            'compliance_mode' => ['nullable', 'string', Rule::in(CookieSite::COMPLIANCE_MODES)],
        ]);

        $domain = $this->onboarding->normalizeDomain($validated['domain']);

        /** @var User $user */
        $user = $request->user();
        $site = $this->onboarding->createSite($user, [
            ...$validated,
            'domain' => $domain,
        ]);

        $origin = $request->getSchemeAndHttpHost();

        return response()->json([
            'ok' => true,
            'site' => $this->summary($site, $origin),
            'install' => $this->onboarding->installDetails($site, $origin),
            'next_steps' => $this->onboarding->nextSteps($site, $origin),
        ], 201);
    }

    public function show(Request $request, string $cookieSite): JsonResponse
    {
        $site = $this->findOwned($request, $cookieSite);
        $origin = $request->getSchemeAndHttpHost();

        return response()->json([
            'ok' => true,
            'site' => [
                ...$this->summary($site, $origin),
                'config' => $site->toEmbedConfig(),
            ],
            'install' => $this->onboarding->installDetails($site, $origin),
        ]);
    }

    public function update(Request $request, string $cookieSite): JsonResponse
    {
        $site = $this->findOwned($request, $cookieSite);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'domain' => ['sometimes', 'string', 'min:3', 'max:255', new DomainHost($this->onboarding)],
            'compliance_mode' => ['sometimes', 'string', Rule::in(CookieSite::COMPLIANCE_MODES)],
            'position' => ['sometimes', 'string', Rule::in(CookieSite::POSITIONS)],
            'theme' => ['sometimes', 'string', Rule::in(CookieSite::THEMES)],
            'accent_color' => ['sometimes', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'heading' => ['sometimes', 'string', 'min:2', 'max:160'],
            'message' => ['sometimes', 'string', 'min:5', 'max:1000'],
            'accept_all_label' => ['sometimes', 'string', 'min:1', 'max:64'],
            'reject_all_label' => ['sometimes', 'string', 'min:1', 'max:64'],
            'customize_label' => ['sometimes', 'string', 'min:1', 'max:64'],
            'save_preferences_label' => ['sometimes', 'string', 'min:1', 'max:64'],
            'privacy_policy_url' => ['sometimes', 'nullable', 'string', 'url:http,https', 'max:255'],
            'show_reject_all' => ['sometimes', 'boolean'],
            'show_close_button' => ['sometimes', 'boolean'],
            'respect_dnt' => ['sometimes', 'boolean'],
            'respect_gpc' => ['sometimes', 'boolean'],
            'auto_block_scripts' => ['sometimes', 'boolean'],
            'consent_expiry_days' => ['sometimes', 'integer', 'min:1', 'max:730'],
            'categories' => ['sometimes', 'array', 'list', 'min:1', 'max:10'],
            'categories.*' => ['array:key,name,description,required,enabled_by_default,cookies'],
            'categories.*.key' => ['required_with:categories', 'string', 'alpha_dash:ascii', 'distinct', 'max:32'],
            'categories.*.name' => ['required_with:categories', 'string', 'min:1', 'max:64'],
            'categories.*.description' => ['required_with:categories', 'string', 'min:1', 'max:280'],
            'categories.*.required' => ['required_with:categories', 'boolean'],
            'categories.*.enabled_by_default' => ['required_with:categories', 'boolean'],
            'categories.*.cookies' => ['present_with:categories', 'array', 'list', 'max:20'],
            'categories.*.cookies.*' => ['string', 'max:64'],
        ]);

        if (isset($validated['domain'])) {
            $validated['domain'] = $this->onboarding->normalizeDomain($validated['domain']);
        }

        if ($validated !== []) {
            $site->applyBannerConfig($validated);
        }

        $origin = $request->getSchemeAndHttpHost();

        return response()->json([
            'ok' => true,
            'site' => [
                ...$this->summary($site->refresh(), $origin),
                'config' => $site->toEmbedConfig(),
            ],
            'install' => $this->onboarding->installDetails($site, $origin),
            'note' => $validated === []
                ? 'No banner settings were submitted.'
                : 'Banner config updated. Visitors are re-prompted because the consent version changed.',
        ]);
    }

    public function destroy(Request $request, string $cookieSite): JsonResponse
    {
        $site = $this->findOwned($request, $cookieSite);
        $site->delete();

        return response()->json([
            'ok' => true,
            'deleted' => $cookieSite,
        ]);
    }

    public function verify(Request $request, string $cookieSite): JsonResponse
    {
        $site = $this->findOwned($request, $cookieSite);
        $verification = $this->installVerifier->verify($site);

        return response()->json([
            'ok' => true,
            'site' => $this->summary($site, $request->getSchemeAndHttpHost()),
            'verification' => $verification,
        ]);
    }

    public function verification(Request $request, string $cookieSite): JsonResponse
    {
        $site = $this->findOwned($request, $cookieSite);

        return response()->json([
            'ok' => true,
            'verification' => $site->installVerification(),
        ]);
    }

    public function analytics(Request $request, string $cookieSite): JsonResponse
    {
        $site = $this->findOwned($request, $cookieSite);
        $days = (int) $request->query('days', '14');

        return response()->json([
            'ok' => true,
            'public_key' => $site->public_key,
            'analytics' => $this->analytics->summarize($site, max(1, min(90, $days))),
        ]);
    }

    public function snapshots(Request $request, string $cookieSite): JsonResponse
    {
        $site = $this->findOwned($request, $cookieSite);

        return response()->json($site->snapshots()->orderByDesc('version')
            ->paginate(50, ['id', 'version', 'change_note', 'created_at']));
    }

    public function snapshot(Request $request, string $cookieSite, string $snapshot): JsonResponse
    {
        $site = $this->findOwned($request, $cookieSite);

        return response()->json([
            'ok' => true,
            'snapshot' => $site->snapshots()->findOrFail($snapshot),
        ]);
    }

    public function events(Request $request, string $cookieSite, ConsentEventExportService $export): Response
    {
        return $export->export($this->findOwned($request, $cookieSite), $request->query());
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(CookieSite $site, string $origin): array
    {
        return [
            'public_key' => $site->public_key,
            'name' => $site->name,
            'domain' => $site->domain,
            'compliance_mode' => $site->compliance_mode,
            'status' => 'live',
            'script_url' => app(EmbedScriptGenerator::class)->scriptUrl($site, $origin),
            'studio_url' => $origin.'/?site='.$site->public_key,
            'created_at' => $site->created_at?->toIso8601String(),
            ...$site->installVerification(),
        ];
    }

    private function findOwned(Request $request, string $publicKey): CookieSite
    {
        /** @var User $user */
        $user = $request->user();

        $site = CookieSite::query()
            ->where('public_key', $publicKey)
            ->where('is_demo', false)
            ->where('user_id', $user->id)
            ->first();

        abort_if($site === null, 404, 'No site with that public key exists in this workspace.');

        return $site;
    }
}
