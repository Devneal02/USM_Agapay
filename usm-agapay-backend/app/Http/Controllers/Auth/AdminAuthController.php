<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\GoogleAuthService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * AdminAuthController
 *
 * Dedicated authentication path for the System Administrator, separate from
 * the public Google OAuth flow.
 *
 * Authentication only — authorization stays entirely on the existing Spatie
 * `system_admin` role → permission → policy → presentation-profile pipeline.
 * No new admin flags or role are introduced; on success the user receives the
 * same Sanctum personal-access token and payload as every other login path.
 *
 * Endpoint:
 *   POST /api/admin/login — email + password, restricted to the
 *                           `system_admin` Spatie role.
 */
class AdminAuthController extends Controller
{
    public function __construct(
        private readonly GoogleAuthService $authService,
    ) {}

    /**
     * POST /api/admin/login
     *
     * Authenticates a user ONLY if they hold the existing `system_admin`
     * Spatie role. Every failure — missing user, wrong password, disabled
     * account, or non-admin role — returns the same generic message so the
     * response never reveals which check failed.
     *
     * Response (200): { token, warning, user } — identical shape to the
     * public auth flow; `presentation_profile` is derived by
     * AuthController::formatUser() from the role record, never hardcoded.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        /** @var User|null $user */
        $user = User::query()->where('email', $data['email'])->first();

        $authenticated = $user
            && $user->password
            && Hash::check($data['password'], $user->password)
            && $user->isSystemAdmin()
            && ! $user->isSuspended()
            && ! $user->isDisabled();

        if (! $authenticated) {
            Log::warning('Admin auth: failed login attempt', [
                'email' => $data['email'],
                'ip' => $request->ip(),
            ]);

            return response()->json(
                ['message' => __('Invalid administrator credentials.')],
                401,
            );
        }

        return response()->json([
            'token' => $this->authService->issueToken($user),
            'warning' => $user->isWarning(),
            'user' => AuthController::formatUser($user->load('offices')),
        ]);
    }
}
