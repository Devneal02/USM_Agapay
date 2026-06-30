<?php

namespace App\Http\Middleware;

use App\Domain\Auth\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckAccountStatus
 *
 * Applied to auth:sanctum protected routes as an extra safety net.
 * Accounts can be suspended or disabled AFTER a token is issued;
 * this middleware enforces the status on every subsequent request.
 *
 * Status behaviour:
 *   suspended → 403 JSON
 *   disabled  → 403 JSON
 *   warning   → allow, but inject X-Account-Warning header (frontend reads it)
 *   active    → pass through
 */
class CheckAccountStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            // Not authenticated — let auth:sanctum middleware handle the 401
            return $next($request);
        }

        if ($user->isSuspended()) {
            return response()->json(
                ['message' => 'Account suspended.'],
                403,
            );
        }

        if ($user->isDisabled()) {
            return response()->json(
                ['message' => 'Account disabled. Contact administrator.'],
                403,
            );
        }

        $response = $next($request);

        // Surface warning status non-intrusively via a response header
        if ($user->isWarning()) {
            $response->headers->set('X-Account-Warning', 'true');
        }

        return $response;
    }
}
