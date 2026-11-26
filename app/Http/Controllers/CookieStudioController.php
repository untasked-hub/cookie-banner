<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCookieSiteRequest;
use App\Http\Requests\UpdateCookieSiteRequest;
use App\Models\CookieSite;
use App\Services\ConsentAnalyticsService;
use App\Services\CookieBannerDemoSeeder;
use App\Services\SiteOnboardingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CookieStudioController extends Controller
{
    public function __construct(
        private readonly CookieBannerDemoSeeder $demoSeeder,
        private readonly ConsentAnalyticsService $analyticsService,
        private readonly SiteOnboardingService $onboarding,
    ) {}

    public function index(Request $request): Response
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
            'activeSite' => $activeSite->toArray(),
            'canEditActive' => $this->ownsSite($request, $activeSite),
            'analytics' => $this->analyticsService->summarize($activeSite),
            // Everything the getting-started checklist needs, so the first screen
            // after signup already contains the finished embed tag.
            'install' => $this->onboarding->installDetails($activeSite, $request->getSchemeAndHttpHost()),
            'nextSteps' => $this->onboarding->nextSteps($activeSite, $request->getSchemeAndHttpHost()),
            'apiDocsUrl' => url('/api/v1'),
        ]);
    }

    public function store(StoreCookieSiteRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $ownerToken = $this->ensureOwnerToken($request);

        // Guests can still create one session-owned site, which is claimed
        // automatically the moment they create an account (see AuthController).
        $site = $this->onboarding->createSite($request->user(), $validated, $ownerToken);

        return redirect()->route('home', ['site' => $site->public_key])
            ->with('flash', "{$site->name} is live. Paste the script tag below into your site's <head>.");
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
        if (! $cookieSite->is_demo && ! $this->ownsSite($request, $cookieSite)) {
            abort(403, 'Cannot export this site.');
        }

        return response()->json([
            'schema' => 'cookiebanner/v1',
            'license' => 'MIT',
            'self_host' => [
                'embed_script_path' => "/embed/{$cookieSite->public_key}.js",
                'consent_endpoint' => "/api/consent/{$cookieSite->public_key}",
            ],
            'config' => $cookieSite->toEmbedConfig(),
        ], 200, [
            'Content-Disposition' => 'attachment; filename="cookiebanner-'.$cookieSite->public_key.'.json"',
        ]);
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
