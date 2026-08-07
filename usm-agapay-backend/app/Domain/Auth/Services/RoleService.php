<?php

namespace App\Domain\Auth\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Auth\Enums\PresentationProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
    /**
     * Slugs of the seed-provided roles. These are guarded from deletion,
     * renaming, and presentation-profile changes because the rest of the
     * system (auth flows, office-hour checks, channel routing) depends on
     * them. Their descriptions and permission sets may still be tuned.
     */
    public const BUILT_IN_ROLE_SLUGS = ['client', 'service_staff', 'office_admin', 'system_admin'];

    public function __construct(
        private readonly PermissionDependencyService $dependencyService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function isBuiltInRole(Role|string $role): bool
    {
        $slug = $role instanceof Role ? $role->name : $role;

        return in_array($slug, self::BUILT_IN_ROLE_SLUGS, true);
    }

    /**
     * Throw unless the given role may be deleted.
     */
    public function assertDeletable(Role $role): void
    {
        if ($this->isBuiltInRole($role)) {
            throw ValidationException::withMessages([
                'role' => 'Built-in roles cannot be deleted.',
            ]);
        }

        $userCount = $role->users()->count();
        if ($userCount > 0) {
            $suffix = $userCount === 1
                ? '1 user is still assigned to this role.'
                : "{$userCount} users are still assigned to this role.";

            throw ValidationException::withMessages([
                'role' => "Cannot delete role. {$suffix} Reassign or remove those users first.",
            ]);
        }
    }

    /**
     * Update a role's display name, description, presentation profile,
     * and/or permission set.
     *
     * @param  array{name?: string, description?: string, presentation_profile?: string, permissions?: array<string>}  $data
     */
    public function updatePermissions(Role $role, array $data, ?Request $request = null): Role
    {
        if ($this->isBuiltInRole($role)) {
            $currentDisplayName = $role->display_name ?: $role->name;

            if (array_key_exists('name', $data) && $data['name'] !== $currentDisplayName) {
                throw ValidationException::withMessages([
                    'name' => 'Built-in roles cannot be renamed.',
                ]);
            }

            if (
                array_key_exists('presentation_profile', $data)
                && $data['presentation_profile'] !== $role->presentation_profile
            ) {
                throw ValidationException::withMessages([
                    'presentation_profile' => 'Built-in roles cannot change their presentation profile.',
                ]);
            }
        }

        $role->update([
            'display_name' => array_key_exists('name', $data) ? $data['name'] : $role->display_name,
            'description' => array_key_exists('description', $data) ? $data['description'] : $role->description,
            'presentation_profile' => array_key_exists('presentation_profile', $data) ? $data['presentation_profile'] : $role->presentation_profile,
        ]);

        if (! array_key_exists('permissions', $data)) {
            return $role;
        }

        $requestedPermissions = $data['permissions'];

        $oldPermissionSlugs = $role->permissions->pluck('name')->sort()->values()->all();

        $this->syncRolePermissions($role, $requestedPermissions);

        $newPermissionSlugs = collect($this->dependencyService->resolveDependencies($requestedPermissions))->sort()->values()->all();

        if ($oldPermissionSlugs !== $newPermissionSlugs) {
            try {
                $this->logAuditAndNotify($role, $oldPermissionSlugs, $newPermissionSlugs, $request);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $role;
    }

    /**
     * Create a brand-new role with optional permission assignments.
     *
     * @param  array{name: string, display_name: string, description?: ?string, presentation_profile?: string, permissions?: array<string>}  $data
     */
    public function createRole(array $data, ?Request $request = null): Role
    {
        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
            'display_name' => $data['display_name'],
            'description' => $data['description'] ?? null,
            'presentation_profile' => $data['presentation_profile'] ?? PresentationProfile::default()->value,
        ]);

        if (! empty($data['permissions'])) {
            $this->syncRolePermissions($role, $data['permissions']);
        }

        try {
            $this->auditLogger->log(
                action: 'role.created',
                module: 'Access Control',
                description: "Created role: {$role->display_name}",
                entityType: 'Role',
                entityId: (string) $role->id,
                payload: [
                    'role' => $role->name,
                    'role_display_name' => $role->display_name,
                    'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
                ],
                actor: $request?->user(),
                request: $request,
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return $role;
    }

    /**
     * Clone an existing role, copying its permissions (never its users).
     */
    public function cloneRole(Role $source, ?Request $request = null): Role
    {
        $sourceName = $source->display_name ?: $source->name;
        $displayName = mb_substr($sourceName, 0, 240) . ' (Clone)';

        $role = Role::create([
            'name' => $this->uniqueRoleName($source->name),
            'guard_name' => 'web',
            'display_name' => $displayName,
            'description' => $source->description,
            'presentation_profile' => $source->presentation_profile ?? PresentationProfile::default()->value,
        ]);

        $permissionSlugs = $source->permissions()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->all();

        $this->syncRolePermissions($role, $permissionSlugs);

        try {
            $this->auditLogger->log(
                action: 'role.cloned',
                module: 'Access Control',
                description: "Cloned role: {$displayName} from {$sourceName}",
                entityType: 'Role',
                entityId: (string) $role->id,
                payload: [
                    'role' => $role->name,
                    'role_display_name' => $displayName,
                    'source_role' => $source->name,
                    'source_role_display_name' => $sourceName,
                    'permissions' => $permissionSlugs,
                ],
                actor: $request?->user(),
                request: $request,
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return $role;
    }

    /**
     * Delete a custom role. Built-in roles are rejected, as are roles that
     * still have users assigned (to avoid silently leaving users without
     * any role). Writes an audit-log entry.
     */
    public function deleteRole(Role $role, ?Request $request = null): void
    {
        $this->assertDeletable($role);

        DB::transaction(function () use ($role, $request): void {
            $slug = $role->name;
            $displayName = $role->display_name ?: $slug;

            $role->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            try {
                $this->auditLogger->log(
                    action: 'role.deleted',
                    module: 'Access Control',
                    description: "Deleted role: {$displayName}",
                    entityType: 'Role',
                    entityId: (string) $role->id,
                    payload: [
                        'role' => $slug,
                        'role_display_name' => $displayName,
                    ],
                    actor: $request?->user(),
                    request: $request,
                );
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /**
     * Resolve dependency closure, validate the set, and sync it to the role.
     *
     * @param  array<string>  $permissionSlugs
     */
    private function syncRolePermissions(Role $role, array $permissionSlugs): void
    {
        $resolvedPermissions = $this->dependencyService->resolveDependencies($permissionSlugs);

        $violations = $this->dependencyService->validateDependencies($resolvedPermissions);
        if (! empty($violations)) {
            throw ValidationException::withMessages([
                'permissions' => 'Missing required dependencies: ' . implode(', ', $violations),
            ]);
        }

        // Fetch permission models for the 'web' guard to avoid auto-creating sanctum permissions.
        $permissions = Permission::where('guard_name', 'web')
            ->whereIn('name', $resolvedPermissions)
            ->get();

        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Find an unused role slug based on the source role name.
     */
    private function uniqueRoleName(string $baseSlug): string
    {
        $candidate = $baseSlug . '_clone';
        $i = 2;

        while (Role::where('guard_name', 'web')->where('name', $candidate)->exists()) {
            $candidate = $baseSlug . '_clone_' . $i;
            $i++;
        }

        return $candidate;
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
            module: 'Access Control',
            description: "Updated permissions for role: {$role->display_name}",
            entityType: 'Role',
            entityId: (string) $role->id,
            payload: [
                'role' => $role->name,
                'role_display_name' => $role->display_name,
                'old_permissions' => $oldSlugs,
                'new_permissions' => $newSlugs,
                'added' => array_values(array_diff($newSlugs, $oldSlugs)),
                'removed' => array_values(array_diff($oldSlugs, $newSlugs)),
            ],
            actor: $actor,
            request: $request,
        );

        $added = array_values(array_diff($newSlugs, $oldSlugs));
        $removed = array_values(array_diff($oldSlugs, $newSlugs));

        foreach (User::role($role->name)->get() as $user) {
            $notification = Notification::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => 'rbac.role_permissions_changed',
                'data' => [
                    'role' => $role->name,
                    'role_display_name' => $role->display_name,
                    'permissions' => $newSlugs,
                    'added' => $added,
                    'removed' => $removed,
                    'message' => 'Your role permissions have been updated.',
                ],
            ]);

            event(new NotificationSent($notification));
        }
    }
}