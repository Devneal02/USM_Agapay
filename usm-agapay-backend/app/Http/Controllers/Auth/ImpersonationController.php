<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\PrivilegeGuard;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ImpersonationController
 *
 * Allows an authorized system administrator to temporarily act as
 * another user for troubleshooting.  Impersonation sessions are
 * issued as a dedicated Sanctum token named `impersonation:{adminId}`
 * so nested impersonation can be blocked and the stop endpoint can
 * attribute the session back to the originating admin.
 */
class ImpersonationController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * POST /api/admin/users/{user}/impersonate
     *
     * Begin impersonating the given user. Returns a token + user payload
     * shaped exactly like the regular login response so the frontend can
     * reuse its existing session-hydration flow.
     */
    public function start(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();

        // Gate::before implicitly grants system_admin every ability, so the
        // policy would be bypassed for them — enforce the hard rules here.
        if ($actor->is($user)) {
            return response()->json(['message' => 'You cannot impersonate yourself.'], 403);
        }

        if ($user->isSystemAdmin()) {
            return response()->json(['message' => 'System administrators cannot be impersonated.'], 403);
        }

        if ($user->isSuspended() || $user->isDisabled()) {
            return response()->json(['message' => 'That account cannot be impersonated.'], 403);
        }

        $this->authorize('impersonate', $user);
        app(PrivilegeGuard::class)->user($actor, $user);

        $currentToken = $actor->currentAccessToken();
        if ($currentToken && str_starts_with((string) $currentToken->name, 'impersonation:')) {
            return response()->json(['message' => 'Nested impersonation is not allowed.'], 422);
        }

        $token = $user->createToken('impersonation:'.$actor->id, ['*'], now()->addMinutes(60))->plainTextToken;

        try {
            $this->auditLogger->log(
                actor: $actor,
                action: 'user.impersonation_started',
                module: 'User Management',
                description: "{$actor->name} impersonated {$user->name}",
                entityType: 'User',
                entityId: (string) $user->id,
                payload: [
                    'impersonator_id' => $actor->id,
                    'impersonator_name' => $actor->name,
                ],
                request: $request,
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'token' => $token,
            'warning' => $user->isWarning(),
            'user' => AuthController::formatUser($user->load('offices')),
            'impersonator' => [
                'id' => $actor->id,
                'name' => $actor->name,
                'email' => $actor->email,
            ],
        ]);
    }

    /**
     * POST /api/auth/impersonation/stop
     *
     * End the current impersonation session by revoking its token.
     */
    public function stop(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (! $token || ! str_starts_with((string) $token->name, 'impersonation:')) {
            return response()->json(['message' => 'Not currently impersonating.'], 400);
        }

        $target = $request->user();
        $impersonatorId = (int) substr((string) $token->name, strlen('impersonation:'));
        $impersonator = User::find($impersonatorId);

        $token->delete();

        try {
            $this->auditLogger->log(
                actor: $impersonator,
                action: 'user.impersonation_stopped',
                module: 'User Management',
                description: ($impersonator?->name ?? 'Unknown admin')." stopped impersonating {$target->name}",
                entityType: 'User',
                entityId: (string) $target->id,
                payload: [
                    'impersonator_id' => $impersonatorId,
                    'impersonator_name' => $impersonator?->name,
                ],
                request: $request,
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['message' => 'Impersonation ended.']);
    }
}
