<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterAgentRequest;
use App\Models\ConsentEvent;
use App\Models\User;
use App\Services\EmbedScriptGenerator;
use App\Services\SiteOnboardingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkspaceApiController extends Controller
{
    public function __construct(private readonly SiteOnboardingService $onboarding) {}

    /**
     * Machine-readable quickstart. An agent can read this endpoint and finish
     * setup without rendering the marketing page or scraping HTML.
     */
    public function docs(Request $request): JsonResponse
    {
        $origin = $request->getSchemeAndHttpHost();

        return response()->json([
            'ok' => true,
            'service' => 'CookieBanner Studio API',
            'version' => 'v1',
            'summary' => 'Create a workspace, register the site you are building, and get one script tag that renders a cookie banner and records consent.',
            'auth' => [
                'type' => 'bearer',
                'header' => 'Authorization: Bearer <workspace_token>',
                'note' => 'Tokens are returned once from /api/v1/register or /api/v1/token. Store yours in a secret manager.',
            ],
            'quickstart' => [
                'POST /api/v1/register {"email":"you@example.com","domain":"docs.example.com"} returns a token plus a ready banner and script tag.',
                'Paste install.script_tag inside the <head> of your site.',
                'Paste install.preferences_snippet on pages with the embed to let visitors change or withdraw consent. Loading a page with #cookie-preferences also opens the panel.',
                'Optional: PATCH /api/v1/sites/{public_key} to change copy, colours, position or categories.',
                'GET /api/v1/sites/{public_key}/analytics for consent counts.',
            ],
            'curl' => [
                'register' => "curl -s -X POST {$origin}/api/v1/register -H 'Content-Type: application/json' -H 'Accept: application/json' -d '{\"email\":\"you@example.com\",\"domain\":\"docs.example.com\"}'",
                'add_site' => "curl -s -X POST {$origin}/api/v1/sites -H 'Authorization: Bearer TOKEN' -H 'Content-Type: application/json' -d '{\"domain\":\"app.example.com\"}'",
                'list_sites' => "curl -s {$origin}/api/v1/sites -H 'Authorization: Bearer TOKEN'",
            ],
            'endpoints' => [
                ['method' => 'POST', 'path' => '/api/v1/register', 'auth' => false, 'body' => [
                    'email' => 'required|email',
                    'password' => 'optional, min 8 chars; generated when omitted',
                    'name' => 'optional',
                    'domain' => 'optional — creates the first banner immediately',
                ]],
                ['method' => 'POST', 'path' => '/api/v1/token', 'auth' => false, 'body' => ['email' => 'required', 'password' => 'required']],
                ['method' => 'GET', 'path' => '/api/v1/me', 'auth' => true],
                ['method' => 'POST', 'path' => '/api/v1/token/rotate', 'auth' => true],
                ['method' => 'GET', 'path' => '/api/v1/sites', 'auth' => true],
                ['method' => 'POST', 'path' => '/api/v1/sites', 'auth' => true, 'body' => [
                    'domain' => 'required — bare host or full URL',
                    'name' => 'optional, derived from the domain when omitted',
                    'compliance_mode' => 'opt_in|opt_out|notice_only',
                ]],
                ['method' => 'GET', 'path' => '/api/v1/sites/{public_key}', 'auth' => true],
                ['method' => 'PATCH', 'path' => '/api/v1/sites/{public_key}', 'auth' => true],
                ['method' => 'DELETE', 'path' => '/api/v1/sites/{public_key}', 'auth' => true],
                ['method' => 'GET', 'path' => '/api/v1/sites/{public_key}/analytics', 'auth' => true],
                ['method' => 'GET', 'path' => '/api/v1/sites/{public_key}/snapshots', 'auth' => true, 'note' => 'Lists published snapshots newest first, 50 per page.'],
                ['method' => 'GET', 'path' => '/api/v1/sites/{public_key}/snapshots/{snapshot}', 'auth' => true, 'note' => 'Returns the stored banner config for a snapshot ID.'],
                ['method' => 'GET', 'path' => '/api/v1/sites/{public_key}/events', 'auth' => true, 'query' => [
                    'format' => 'json (default) or csv (attachment)',
                    'days' => 'integer, clamped to 1–365, default 90',
                    'action' => 'optional, '.implode('|', ConsentEvent::ACTIONS),
                    'consent_version' => 'optional integer',
                ], 'note' => 'Exports up to 5000 events newest first. Invalid filters fall back to their defaults.'],
            ],
            'public_endpoints' => [
                ['method' => 'GET', 'path' => '/embed/{public_key}.js', 'note' => 'The banner script you add to your site.'],
                ['method' => 'POST', 'path' => '/api/consent/{public_key}', 'note' => 'Consent capture used by the embed script; CORS-open.'],
            ],
        ]);
    }

    public function register(RegisterAgentRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $generatedPassword = null;

        $password = $validated['password'] ?? null;
        if (! is_string($password) || $password === '') {
            $password = $generatedPassword = Str::password(20, symbols: false);
        }

        [$user, $token, $site] = DB::transaction(function () use ($validated, $password) {
            $emailLocal = Str::before($validated['email'], '@');
            $name = Str::title(Str::replace(['.', '_', '-'], ' ', $emailLocal));
            $user = User::query()->createOrFirst(['email' => $validated['email']], [
                'name' => $validated['name'] ?? (trim($name) ?: 'Workspace'),
                'password' => $password,
            ]);

            if (! $user->wasRecentlyCreated) {
                throw ValidationException::withMessages(['email' => 'An account with this email already exists.']);
            }

            $site = isset($validated['domain']) ? $this->onboarding->createSite($user, [
                'domain' => $validated['domain'],
                'name' => $validated['name'] ?? null,
            ]) : null;

            return [$user, $user->issueApiToken(), $site];
        });

        $origin = $request->getSchemeAndHttpHost();
        $payload = [
            'ok' => true,
            'workspace' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'token' => $token,
            'password' => $generatedPassword,
            'auth' => 'Send Authorization: Bearer '.$token,
            'note' => 'The token is shown once. Sign in to the studio with your email and this password to configure banners in the browser.',
            'studio_url' => $origin.'/',
        ];

        if ($site !== null) {
            $payload['site'] = [
                'public_key' => $site->public_key,
                'name' => $site->name,
                'domain' => $site->domain,
            ];
            $payload['install'] = $this->onboarding->installDetails($site, $origin);
            $payload['next_steps'] = $this->onboarding->nextSteps($site, $origin);
        } else {
            $payload['next_steps'] = [
                'POST /api/v1/sites {"domain":"example.com"} to create your first banner.',
            ];
        }

        return response()->json($payload, 201, ['Cache-Control' => 'no-store']);
    }

    public function token(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'ok' => false,
                'error' => 'invalid_credentials',
                'message' => 'Email or password is incorrect.',
            ], 401);
        }

        return response()->json([
            'ok' => true,
            'workspace' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'token' => $user->issueApiToken(),
            'note' => 'Previous tokens for this workspace are now invalid.',
        ], 200, ['Cache-Control' => 'no-store']);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $origin = $request->getSchemeAndHttpHost();

        return response()->json([
            'ok' => true,
            'workspace' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'sites' => $user->cookieSites()->orderByDesc('id')->get()->map(fn ($site) => [
                'public_key' => $site->public_key,
                'name' => $site->name,
                'domain' => $site->domain,
                'script_url' => app(EmbedScriptGenerator::class)->scriptUrl($site, $origin),
                'studio_url' => $origin.'/?site='.$site->public_key,
            ])->all(),
        ]);
    }

    public function rotate(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'ok' => true,
            'token' => $user->issueApiToken(),
            'note' => 'Previous tokens for this workspace are now invalid.',
        ], 200, ['Cache-Control' => 'no-store']);
    }
}
