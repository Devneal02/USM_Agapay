<?php

namespace App\Domain\Auth\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use App\Events\NotificationSent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * UserPermissionService
 *
 * Grants or revokes individual (direct) permission overrides on a
 * per-user basis — the missing piece of the Permission-First
 * architecture described in Implementation Plan V6 §6.
 *
 * Dependency enforcement:
 *  - Grant: auto-resolves and grants all missing prerequisites so no
 *    invalid combination can ever be persisted.
 *  - Revoke: validates that remaining direct permissions still have
 *    their dependencies satisfied.  Returns validation errors if not.
 */
class UserPermissionService
{
    public function __construct(
        private readonly PermissionDependencyService $dependencyService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Grant a permission (and all missing prerequisites) directly to a user.
     */
    public function grantPermission(User $user, string $permissionSlug, ?Request $request = null): User
    {
        if ($request) {
            $guard = app(PrivilegeGuard::class);
            $guard->user($request->user(), $user);
            $guard->permissions($request->user(), [$permissionSlug]);
        }
        $permission = Permission::where('name', $permissionSlug)
            ->where('guard_name', 'web')
            ->first();

        if (! $permission) {
            throw ValidationException::withMessages([
                'permission' => "Permission '{$permissionSlug}' does not exist.",
            ]);
        }

        // Resolve transitive dependencies for the requested permission.
        $toResolve = $this->dependencyService->resolveDependencies([$permissionSlug]);

        $existingSlugs = $user->getAllPermissions()->pluck('name')->all();

        // Only grant permissions the user doesn't already have.
        $newPerms = collect($toResolve)->diff($existingSlugs)->values()->all();

        if (! empty($newPerms)) {
            $permModels = Permission::where('guard_name', 'web')
                ->whereIn('name', $newPerms)
                ->get();

            $user->givePermissionTo($permModels);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        $this->logAuditAndNotify($user, 'user.permission_granted', [$permissionSlug], $request);

        return $user;
    }

    /**
     * Revoke a direct permission from a user.
     *
     * If removing the permission would invalidate any remaining direct
     * permissions, validation errors are returned instead.
     */
    public function revokePermission(User $user, string $permissionSlug, ?Request $request = null): User
    {
        if ($request) {
            $guard = app(PrivilegeGuard::class);
            $guard->user($request->user(), $user);
            $guard->permissions($request->user(), [$permissionSlug]);
        }
        $permission = Permission::where('name', $permissionSlug)
            ->where('guard_name', 'web')
            ->first();

        if (! $permission) {
            throw ValidationException::withMessages([
                'permission' => "Permission '{$permissionSlug}' does not exist.",
            ]);
        }

        // Verify the user actually holds this as a direct permission.
        $directSlugs = $user->getDirectPermissions()->pluck('name')->all();

        if (! in_array($permissionSlug, $directSlugs, true)) {
            throw ValidationException::withMessages([
                'permission' => "Permission '{$permissionSlug}' is not directly assigned to this user.",
            ]);
        }

        // Compute the remaining direct set after removal.
        $remaining = collect($directSlugs)->reject(fn ($s) => $s === $permissionSlug)->values()->all();

        // Validate that remaining direct permissions are internally consistent.
        $violations = $this->dependencyService->validateDependencies($remaining);

        if (! empty($violations)) {
            throw ValidationException::withMessages([
                'permission' => 'Cannot revoke: other direct permissions depend on it. '.implode(', ', $violations),
            ]);
        }

        $user->revokePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->logAuditAndNotify($user, 'user.permission_revoked', [$permissionSlug], $request);

        return $user;
    }

    /**
     * Write audit log + send RBAC notification for the granted/revoked permission.
     */
    private function logAuditAndNotify(User $user, string $action, array $permissionSlugs, ?Request $request): void
    {
        $permissionSlug = implode(', ', $permissionSlugs);
        $this->auditLogger->log(
            action: $action,
            module: 'Access Control',
            description: $action === 'user.permission_granted'
                ? "Granted permission ({$permissionSlug}) to {$user->name}"
                : "Revoked permission ({$permissionSlug}) from {$user->name}",
            entityType: 'User',
            entityId: (string) $user->id,
            payload: [
                'permissions' => $permissionSlugs,
            ],
            actor: $request?->user(),
            request: $request,
        );

        $notification = Notification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'type' => $action,
            'data' => [
                'permissions' => $permissionSlugs,
                'message' => $action === 'user.permission_granted'
                    ? 'New permissions have been granted to your account.'
                    : 'Permissions have been revoked from your account.',
            ],
        ]);

        event(new NotificationSent($notification));
    }
}
