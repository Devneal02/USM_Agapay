<?php

namespace App\Http\Middleware;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\PrivilegeGuard;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnsureSessionActive
 *
 * Idle session timeout enforcement for bearer-token (Sanctum) requests.
 *
 * Compares the current request's personal-access token `last_used_at`
 * against the idle window configured in `config('sanctum.idle_expiration')`
 * (in minutes). A token that has been idle longer than the window is revoked
 * and the request is rejected with 401.
 *
 * This middleware intentionally does NOT touch `last_used_at` itself. The
 * SPA refreshes activity via the dedicated `POST /api/auth/pulse` endpoint,
 * which is only called on real user input. This keeps background polling and
 * websocket traffic from resetting the idle clock (see the "user input only"
 * session-timeout requirement).
 */
class EnsureSessionActive
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! method_exists($user, 'currentAccessToken')) {
            return $next($request);
        }

        $token = $user->currentAccessToken();

        if (! $token) {
            return $next($request);
        }

        if (str_starts_with((string) $token->name, 'impersonation:')) {
            $actor = User::find((int) substr($token->name, strlen('impersonation:')));
            $allowed = $actor && ! $actor->isSuspended() && ! $actor->isDisabled()
                && $actor->can('users.impersonate') && ! $user->isSystemAdmin();
            if ($allowed) {
                try {
                    app(PrivilegeGuard::class)->user($actor, $user);
                } catch (AuthorizationException) {
                    $allowed = false;
                }
            }
            if (! $allowed) {
                $token->delete();

                return response()->json(['message' => 'Impersonation authorization has expired.'], 401);
            }
        }

        $idleMinutes = (int) config('sanctum.idle_expiration', 60);

        // A token that has never been used (no last_used_at) falls back to
        // its creation timestamp for the idle calculation.
        $lastActivity = $token->last_used_at ?? $token->created_at;

        if ($lastActivity && $lastActivity->lte(now()->subMinutes($idleMinutes))) {
            // Session is idle past the allowed window — revoke it and reject.
            $token->delete();

            return response()->json([
                'type' => '/errors/session-expired',
                'title' => 'Session Expired',
                'status' => 401,
                'detail' => 'Your session has expired due to inactivity. Please sign in again.',
                'message' => 'Your session has expired due to inactivity. Please sign in again.',
            ], 401, ['Content-Type' => 'application/problem+json']);
        }

        return $next($request);
    }
}
