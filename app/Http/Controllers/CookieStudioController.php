<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCookieSiteRequest;
use App\Http\Requests\UpdateCookieSiteRequest;
use App\Models\BannerSnapshot;
use App\Models\CookieSite;
use App\Services\AccessibilityAudit;
use App\Services\ConsentCopyLinter;
use App\Services\ConsentAnalyticsService;
use App\Services\ConsentEventExportService;
use App\Services\ConsentLogRetentionService;
use App\Services\CookieBannerDemoSeeder;
use App\Services\EmbedScriptGenerator;
use App\Services\InstallVerifier;
use App\Services\SelfHostDoctor;
use App\Services\SiteOnboardingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CookieStudioController extends Controller
{
    private const CONFIG_SCHEMA_VERSION = 'cookiebanner.config/v1';

    public function __construct(
        private readonly CookieBannerDemoSeeder $demoSeeder,
        private readonly ConsentAnalyticsService $analyticsService,
        private readonly SiteOnboardingService $onboarding,
        private readonly InstallVerifier $installVerifier,
    ) {}

    public function index(Request $request, ConsentLogRetentionService $retention): Response
    {
        $demo = $this->demoSeeder->ensureDemoSite();
        $sites = $this->visibleSites($request, $demo);

        $requestedKey = $request->query('site');
        $activeSite = is_string($requestedKey) && $requestedKey !== ''
            ? $sites->firstWhere('public_key', $requestedKey)
            : null;

        if ($activeSite === null) {
            $activeSite = $sites->firstWhere('is_demo', false) ?? $demo;
        }

        return Inertia::render('Studio', [
            'appName' => config('app.name', 'CookieBanner'),
            'sites' => $sites->map(fn (CookieSite $site) => [
                'id' => $site->id,
                'public_key' => $site->public_key,
                'name' => $site->name,
                'domain' => $site->domain,
                'compliance_mode' => $site->compliance_mode,
                'is_demo' => $site->is_demo,
            ])->values()->all(),
            'previewRuntime' => fn () => app(EmbedScriptGenerator::class)->preview(),
            'activeSite' => $activeSite->toArray(),
            'retention' => $retention->historySummary($activeSite),
            'snapshots' => $activeSite->snapshots()->orderByDesc('version')->limit(50)->get()
                ->map(fn (BannerSnapshot $snapshot) => [
                    'id' => $snapshot->id,
                    'version' => $snapshot->version,
                    'heading' => $snapshot->config['heading'],
                    'message' => $snapshot->config['message'],
                    'accent_color' => $snapshot->config['accentColor'],
                    'theme' => $snapshot->config['theme'],
                    'compliance_mode' => $snapshot->config['complianceMode'],
                    'change_note' => $snapshot->change_note,
                    'created_at' => $snapshot->created_at?->toIso8601String(),
                    'is_current' => $snapshot->version === $activeSite->consent_version,
                ]),
            'canEditActive' => $this->ownsSite($request, $activeSite),
            'analytics' => $this->analyticsService->summarize($activeSite),
            // Everything the getting-started checklist needs, so the first screen
            // after signup already contains the finished embed tag.
            'install' => $this->onboarding->installDetails($activeSite, $request->getSchemeAndHttpHost()),
            'verification' => $activeSite->installVerification(),
            'nextSteps' => $this->onboarding->nextSteps($activeSite, $request->getSchemeAndHttpHost()),
            'apiDocsUrl' => url('/api/v1'),
        ]);
    }

    public function doctor(SelfHostDoctor $doctor): JsonResponse
    {
        return response()->json($doctor->report())->header('Cache-Control', 'no-store');
    }

    public function runAccessibilityAudit(Request $request, CookieSite $cookieSite): JsonResponse
    {
        abort_unless($cookieSite->is_demo || $this->ownsSite($request, $cookieSite), 403, 'Cannot audit this site.');

        return response()->json(AccessibilityAudit::report($cookieSite))->header('Cache-Control', 'no-store');
    }

    public function runCopyLinter(Request $request, CookieSite $cookieSite): JsonResponse
    {
        abort_unless($cookieSite->is_demo || $this->ownsSite($request, $cookieSite), 403, 'Cannot lint this site.');

        return response()->json(ConsentCopyLinter::report($cookieSite))->header('Cache-Control', 'no-store');
    }

    public function store(StoreCookieSiteRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $ownerToken = $this->ensureOwnerToken($request);

        // Guests can still create one session-owned site, which is claimed
        // automatically the moment they create an account (see AuthController).
        $site = $this->onboarding->createSite($request->user(), $validated, $ownerToken);

        return redirect()->route('home', ['site' => $site->public_key])
            ->with('flash', "{$site->name} is ready to install. Open the Install checklist for your script tag.");
    }

    public function update(UpdateCookieSiteRequest $request, CookieSite $cookieSite): RedirectResponse
    {
        $validated = $request->validated();

        $validated['domain'] = $this->onboarding->normalizeDomain($validated['domain']);

        if ($cookieSite->is_demo) {
            $ownerToken = $this->ensureOwnerToken($request);
            $forked = CookieSite::query()->create([
                ...$validated,
                'user_id' => $request->user()?->id,
                'owner_token' => $ownerToken,
                'public_key' => CookieSite::generatePublicKey(),
                'is_demo' => false,
                'consent_version' => 1,
            ]);

            return redirect()->route('home', ['site' => $forked->public_key])
                ->with('flash', 'Saved your configuration as a new workspace site.');
        }

        if (! $this->ownsSite($request, $cookieSite)) {
            abort(403, 'You do not have permission to edit this site.');
        }

        $cookieSite->applyBannerConfig($validated);

        return redirect()->route('home', ['site' => $cookieSite->public_key])
            ->with('flash', 'Banner settings saved.');
    }

    public function verify(Request $request, CookieSite $cookieSite): RedirectResponse
    {
        if ($cookieSite->is_demo || ! $this->ownsSite($request, $cookieSite)) {
            abort(403, 'Cannot verify this site.');
        }

        $verification = $this->installVerifier->verify($cookieSite);
        $status = str_replace('_', ' ', $verification['install_check_status']);
        $detail = $verification['install_check_detail'];

        return redirect()->route('home', ['site' => $cookieSite->public_key])
            ->with('flash', "Verification: {$status} ({$detail})");
    }

    public function destroy(Request $request, CookieSite $cookieSite): RedirectResponse
    {
        if ($cookieSite->is_demo || ! $this->ownsSite($request, $cookieSite)) {
            abort(403, 'Cannot delete this site.');
        }

        $cookieSite->delete();

        return redirect()->route('home')
            ->with('flash', 'Site removed.');
    }

    public function export(Request $request, CookieSite $cookieSite): JsonResponse
    {
        $this->authorizeExport($request, $cookieSite);

        return response()->json([
            'schema' => 'cookiebanner/v1',
            'license' => 'MIT',
            'self_host' => [
                'embed_script_path' => app(EmbedScriptGenerator::class)->scriptUrl($cookieSite, ''),
                'consent_endpoint' => "/api/consent/{$cookieSite->public_key}",
            ],
            'config' => $cookieSite->toEmbedConfig(),
        ], 200, [
            'Content-Disposition' => 'attachment; filename="cookiebanner-'.$cookieSite->public_key.'.json"',
        ]);
    }

    public function exportConfig(Request $request, CookieSite $cookieSite): JsonResponse
    {
        abort_unless($request->user() && $this->ownsSite($request, $cookieSite), 403, 'Cannot export this site.');

        return response()->json([
            'schema_version' => self::CONFIG_SCHEMA_VERSION,
            'exported_at' => now()->toIso8601String(),
            'config' => $cookieSite->only(UpdateCookieSiteRequest::configFields()),
        ], 200, [
            'Content-Disposition' => 'attachment; filename="cookiebanner-config.json"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function importConfig(Request $request, CookieSite $cookieSite): JsonResponse
    {
        abort_unless($request->user() && $this->ownsSite($request, $cookieSite), 403, 'Cannot edit this site.');

        $document = $request->json()->all();
        $rules = UpdateCookieSiteRequest::configRules();
        $validator = Validator::make($document, [
            'schema_version' => ['required', 'string', Rule::in([self::CONFIG_SCHEMA_VERSION])],
            'config' => ['required', 'array'],
            ...Arr::prependKeysWith($rules, 'config.'),
        ], [
            'schema_version.*' => 'The schema_version must be '.self::CONFIG_SCHEMA_VERSION.'.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $config = Arr::only($validator->validated()['config'], UpdateCookieSiteRequest::configFields());
        $config['domain'] = $this->onboarding->normalizeDomain($config['domain']);
        $cookieSite->applyBannerConfig($config);

        $request->session()->flash('flash', 'Configuration imported.');

        return response()->json($cookieSite);
    }

    public function exportSnapshot(Request $request, CookieSite $cookieSite, BannerSnapshot $snapshot): JsonResponse
    {
        $this->authorizeExport($request, $cookieSite);

        return response()->json($snapshot->config, 200, [
            'Content-Disposition' => 'attachment; filename="cookiebanner-'.$cookieSite->public_key.'-v'.$snapshot->version.'.json"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function exportEvents(Request $request, CookieSite $cookieSite, ConsentEventExportService $export): HttpResponse
    {
        $this->authorizeExport($request, $cookieSite);

        return $export->export($cookieSite, $request->query(), download: true);
    }

    private function authorizeExport(Request $request, CookieSite $site): void
    {
        abort_if(! $site->is_demo && ! $this->ownsSite($request, $site), 403, 'Cannot export this site.');
    }

    private function ensureOwnerToken(Request $request): string
    {
        $token = $request->session()->get('cb_owner_token');
        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            $request->session()->put('cb_owner_token', $token);
        }

        return $token;
    }

    private function ownsSite(Request $request, CookieSite $site): bool
    {
        if ($site->is_demo) {
            return false;
        }

        $user = $request->user();
        if ($user !== null && $site->user_id === $user->id) {
            return true;
        }

        $token = $request->session()->get('cb_owner_token');

        return is_string($token) && $token !== '' && $site->user_id === null && $site->owner_token === $token;
    }

    private function visibleSites(Request $request, CookieSite $demo)
    {
        $user = $request->user();
        $token = $request->session()->get('cb_owner_token');

        $owned = CookieSite::query()
            ->where('is_demo', false)
            ->where(function ($query) use ($user, $token) {
                $matched = false;
                if ($user !== null) {
                    $query->orWhere('user_id', $user->id);
                    $matched = true;
                }
                if (is_string($token) && $token !== '') {
                    $query->orWhere(fn ($guest) => $guest->whereNull('user_id')->where('owner_token', $token));
                    $matched = true;
                }
                if (! $matched) {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderByDesc('id')
            ->get();

        return $owned->push($demo);
    }
}
