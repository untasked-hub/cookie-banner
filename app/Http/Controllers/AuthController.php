<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthCredentialsRequest;
use App\Models\CookieSite;
use App\Models\User;
use App\Services\SiteOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly SiteOnboardingService $onboarding) {}

    public function register(AuthCredentialsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        [$user, $claimed, $site] = DB::transaction(function () use ($request, $validated) {
            $name = Str::title(Str::replace(['.', '_', '-'], ' ', Str::before($validated['email'], '@')));
            $user = User::query()->createOrFirst(['email' => $validated['email']], [
                'name' => $validated['name'] ?? (trim($name) ?: 'Workspace'),
                'password' => $validated['password'],
            ]);

            if (! $user->wasRecentlyCreated) {
                throw ValidationException::withMessages([
                    'email' => 'An account with this email already exists. Sign in instead.',
                ]);
            }

            $claimed = $this->claimSessionSites($request, $user);
            $site = $claimed === null && isset($validated['domain'])
                ? $this->onboarding->createSite($user, ['domain' => $validated['domain']])
                : null;

            return [$user, $claimed, $site];
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('cb_owner_token');

        if ($claimed !== null) {
            return redirect()->route('home', ['site' => $claimed->public_key])
                ->with('flash', "Account created — {$claimed->name} is now saved in your workspace. Paste the embed tag below.");
        }

        if ($site !== null) {
            return redirect()->route('home', ['site' => $site->public_key])
                ->with('flash', "Account created and {$site->name} is ready to install. Open the Install checklist for your script tag.");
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
        $claimed = DB::transaction(fn () => $this->claimSessionSites($request, $user));
        $request->session()->forget('cb_owner_token');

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

        $sites = CookieSite::query()
            ->where('owner_token', $token)
            ->where('is_demo', false)
            ->whereNull('user_id');

        $latest = (clone $sites)->latest('id')->lockForUpdate()->first();

        if ($latest !== null) {
            $sites->update(['user_id' => $user->id, 'owner_token' => null]);
        }

        return $latest;
    }
}
