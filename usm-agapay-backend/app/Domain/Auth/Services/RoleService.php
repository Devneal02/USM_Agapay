<?php

namespace App\Domain\Auth\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Notification\Models\Notification;
use App\Events\NotificationSent;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * RoleService
 *
 * Encapsulates the business logic for updating role metadata and
 * syncing role-permission assignments.  Responsibilities:
 *
 *  - Auto-resolving permission dependencies (BFS transitive closure)
 *  - Validating that no invalid permission combination is persisted
 *  - Clearing the Spatie permission cache after mutations
 *  - Writing an audit-log entry for every permission change
 *  - Notifying every user assigned to the affected role
 *
 * Extracted from {@see \App\Http\Controllers\SystemAdmin\RoleController}
 * so the same logic can be reused by the per-user permission override
 * flow and future administrative tooling.
 */
class RoleService
{
    public function __construct(
        private readonly PermissionDependencyService $dependencyService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Update a role's display name, description, and/or permission set.
     *
     * @param  array{name?: string, description?: string, permissions?: array<string>}  $data
     */
    public function updatePermissions(Role $role, array $data, ?Request $request = null): Role
    {
        $role->update([
            'display_name' => array_key_exists('name', $data) ? $data['name'] : $role->display_name,
            'description' => array_key_exists('description', $data) ? $data['description'] : $role->description,
        ]);

        if (! array_key_exists('permissions', $data)) {
            return $role;
        }

        $requestedPermissions = $data['permissions'];

        $resolvedPermissions = $this->dependencyService->resolveDependencies($requestedPermissions);

        $violations = $this->dependencyService->validateDependencies($resolvedPermissions);
        if (! empty($violations)) {
            throw ValidationException::withMessages([
                'permissions' => 'Missing required dependencies: ' . implode(', ', $violations),
            ]);
        }

        $oldPermissionSlugs = $role->permissions->pluck('name')->sort()->values()->all();

        // Fetch permission models for the 'web' guard to avoid auto-creating sanctum permissions.
        $permissions = Permission::where('guard_name', 'web')
            ->whereIn('name', $resolvedPermissions)
            ->get();

        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $newPermissionSlugs = collect($resolvedPermissions)->sort()->values()->all();

        if ($oldPermissionSlugs !== $newPermissionSlugs) {
            $this->logAuditAndNotify($role, $oldPermissionSlugs, $newPermissionSlugs, $request);
        }

        return $role;
    }

    /**
     * Write an audit-log entry and send an RBAC notification to every
     * user assigned to the updated role.
     */
    private function logAuditAndNotify(Role $role, array $oldSlugs, array $newSlugs, ?Request $request): void
    {
        $actor = $request?->user();

        $this->auditLogger->log(
            action: 'role.permissions_changed',
            entityType: 'Role',
            entityId: (string) $role->id,
            payload: [
                'role' => $role->name,
                'from' => $oldSlugs,
                'to' => $newSlugs,
                'added' => array_values(array_diff($newSlugs, $oldSlugs)),
                'removed' => array_values(array_diff($oldSlugs, $newSlugs)),
            ],
            actor: $actor,
            request: $request,
        );

        // Notify each user assigned to this role about the change.
        foreach ($role->users as $user) {
            $notification = Notification::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => 'rbac.role_permissions_changed',
                'data' => [
                    'role' => $role->display_name ?: $role->name,
                    'added' => array_values(array_diff($newSlugs, $oldSlugs)),
                    'removed' => array_values(array_diff($oldSlugs, $newSlugs)),
                    'message' => 'Your role permissions have been updated.',
                ],
            ]);

            event(new NotificationSent($notification));
        }
    }
}