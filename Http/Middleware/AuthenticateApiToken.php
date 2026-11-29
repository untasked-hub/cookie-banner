<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stateless token auth for agent/automation clients.
 *
 * Agents cannot hold a browser session, so every write they make must be
 * authenticated by a long-lived workspace token instead of a CSRF cookie.
 */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! is_string($token) || $token === '') {
            $token = (string) $request->header('X-CookieBanner-Token', '');
        }

        $user = $token === '' ? null : User::findByApiToken($token);

        if ($user === null) {
            return new JsonResponse([
                'ok' => false,
                'error' => 'unauthorized',
                'message' => 'Send your workspace token as "Authorization: Bearer <token>". Create a free workspace at POST /api/v1/register, '
                    .'or open GET /api/v1 for the full quickstart.',
                'docs' => url('/api/v1'),
            ], 401);
        }

        $request->setUserResolver(fn () => $user);
        auth()->setUser($user);

        return $next($request);
    }
}
