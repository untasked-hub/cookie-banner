<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthCredentialsRequest;
use App\Models\CookieSite;
use App\Models\User;
use App\Services\SiteOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly SiteOnboardingService $onboarding) {}

    public function register(AuthCredentialsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (User::query()->where('email', $validated['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists. Sign in instead.',
            ]);
        }

        $user = User::query()->create([
            // A display name is optional: derive one from the address so agents
            // (and busy humans) are never blocked by a cosmetic field.
            'name' => trim((string) ($validated['name'] ?? ''))
                ?: Str::title(Str::replace(['.', '_', '-'], ' ', Str::before($validated['email'], '@'))),
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $claimed = $this->claimSessionSites($request, $user);

        if ($claimed !== null) {
            return redirect()->route('home', ['site' => $claimed->public_key])
                ->with('flash', "Account created — {$claimed->name} is now saved in your workspace. Paste the embed tag below.");
        }

        $domain = $this->onboarding->normalizeDomain((string) ($validated['domain'] ?? ''));

        if ($domain !== '') {
            $site = $this->onboarding->createSite($user, ['domain' => $domain]);

            return redirect()->route('home', ['site' => $site->public_key])
                ->with('flash', "Account created and {$site->name} is live. Paste the script tag below into your site's <head>.");
        }

        return redirect()->route('home')
            ->with('flash', 'Account created. Add the site you are building to get your embed tag.');
    }

    public function login(AuthCredentialsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ], true)) {
            throw ValidationException::withMessages([
                'email' => 'Invalid email or password.',
            ]);
        }

        $request->session()->regenerate();
        /** @var User $user */
        $user = $request->user();
        $claimed = $this->claimSessionSites($request, $user);

        if ($claimed !== null) {
            return redirect()->route('home', ['site' => $claimed->public_key])
                ->with('flash', "Signed in and {$claimed->name} was saved to your workspace.");
        }

        return redirect()->route('home')
            ->with('flash', 'Signed in to your CookieBanner workspace.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('flash', 'Signed out.');
    }

    private function claimSessionSites(Request $request, User $user): ?CookieSite
    {
        $token = $request->session()->get('cb_owner_token');
        if (! is_string($token) || $token === '') {
            return null;
        }

        $claimed = CookieSite::query()
            ->where('owner_token', $token)
            ->whereNull('user_id')
            ->orderByDesc('id')
            ->get();

        $claimed->each->update(['user_id' => $user->id]);

        return $claimed->first();
    }
}
