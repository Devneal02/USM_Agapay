<?php

namespace App\Http\Controllers\SystemAdmin;

use App\Domain\Auth\Models\PermissionDependency;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\RoleService;
use App\Http\Controllers\Controller;
use App\Http\Requests\SystemAdmin\StoreRoleRequest;
use App\Http\Requests\SystemAdmin\UpdateRoleRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * RoleController
 *
 * Thin HTTP controller for Spatie role management.  All business logic
 * — dependency resolution, validation, caching, audit logging, and
 * user notification — is delegated to {@see RoleService}.
 */
class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roleService,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::where('guard_name', 'web')
            ->with(['permissions' => function ($query) {
                $query->where('guard_name', 'web');
            }])
            ->withCount('users')->orderBy('name')->get();

        return response()->json(['data' => $roles->map(fn (Role $role) => $this->rolePayload($role))->values()]);
    }

    public function show(Role $role): JsonResponse
    {
        $this->authorize('view', $role);

        $role->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }])->loadCount('users');

        $role->setRelation('users', $role->users()->orderBy('name')->get(['id', 'name', 'email', 'role', 'status']));

        return response()->json(['data' => $this->rolePayload($role)]);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $role = $this->roleService->updatePermissions($role, $request->validated(), $request);

        return response()->json(['data' => $this->rolePayload($role->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }]))]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $this->authorize('store', Role::class);

        $role = $this->roleService->createRole($request->validated(), $request);

        return response()->json(['data' => $this->rolePayload($role->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }]))], 201);
    }

    /**
     * DELETE /api/admin/roles/{role}
     *
     * Delete a custom role. Built-in roles and roles that still have
     * assigned users are rejected by {@see RoleService::assertDeletable}.
     */
    public function destroy(Role $role, Request $request): JsonResponse
    {
        $this->authorize('delete', $role);

        $this->roleService->deleteRole($role, $request);

        return response()->json(['message' => __('Role deleted successfully.')]);
    }

    /**
     * POST /api/admin/roles/{role}/clone
     *
     * Copy an existing role's metadata and permissions into a new role.
     * Users are never copied.
     */
    public function clone(Request $request, Role $role): JsonResponse
    {
        $this->authorize('clone', $role);

        $role = $this->roleService->cloneRole($role, $request);

        return response()->json(['data' => $this->rolePayload($role->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }]))], 201);
    }

    public function permissions(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $permissions = Permission::where('guard_name', 'web')
            ->with('group')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $permissions->map(fn (Permission $permission) => $this->permissionPayload($permission))->values()]);
    }

    public function dependencies(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $dependencies = PermissionDependency::with(['permission', 'dependsOn'])
            ->whereHas('permission', fn ($q) => $q->where('guard_name', 'web'))
            ->whereHas('dependsOn', fn ($q) => $q->where('guard_name', 'web'))
            ->get()
            ->map(fn (PermissionDependency $dep) => [
                'permission' => $dep->permission->name,
                'depends_on' => $dep->dependsOn->name,
                'type' => $dep->type,
                'group_key' => $dep->group_key,
            ])
            ->values();

        return response()->json(['data' => $dependencies]);
    }

    /**
     * POST /api/admin/roles/{role}/restore-defaults
     *
     * Reset a role's permissions to the seeder defaults.
     */
    public function restoreDefaults(Role $role): JsonResponse
    {
        $this->authorize('restoreDefaults', $role);

        $defaults = $this->getDefaultPermissions($role->name);

        DB::transaction(function () use ($role, $defaults) {
            $role->syncPermissions($defaults);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });

        $role->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }]);

        return response()->json(['data' => $this->rolePayload($role)]);
    }

    /**
     * Get the default permissions for a role, matching the RolePermissionSeeder.
     */
    private function getDefaultPermissions(string $roleSlug): array
    {
        $defaults = [
            'client' => [
                'tickets.view', 'tickets.details', 'tickets.create', 'tickets.comment',
                'tickets.add.attachments', 'tickets.cancel', 'tickets.evaluate',
                'evaluations.submit', 'faq.view', 'dashboard.view', 'profile.view',
                'profile.edit', 'notifications.view', 'settings.view', 'help.view',
            ],
            'service_staff' => [
                'tickets.view', 'tickets.details', 'tickets.comment', 'tickets.add.attachments',
                'faq.view', 'dashboard.view', 'profile.view', 'profile.edit',
                'notifications.view', 'help.view', 'tickets.resolve', 'tickets.cancel',
                'reports.view', 'settings.view',
            ],
            'office_admin' => [
                'tickets.view', 'tickets.details', 'tickets.comment', 'tickets.add.attachments',
                'faq.view', 'dashboard.view', 'profile.view', 'profile.edit',
                'notifications.view', 'help.view', 'tickets.open', 'tickets.transfer',
                'tickets.assign', 'tickets.cancel', 'reports.view', 'reports.export',
                'arta.view', 'settings.view', 'offices.schedule.view', 'offices.schedule.edit',
                'office.staff.view', 'office.staff.add', 'office.staff.remove',
                'office.services.view', 'office.services.create', 'office.services.edit',
                'office.services.delete',
            ],
            'system_admin' => Permission::query()->pluck('name')->reject(
                fn (string $name) => in_array($name, ['tickets.create', 'tickets.view'], true),
            )->values()->all(),
        ];

        return $defaults[$roleSlug] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    private function rolePayload(Role $role): array
    {
        $payload = [
            'id' => $role->id,
            'name' => $role->display_name ?: $role->name,
            'slug' => $role->name,
            'is_built_in' => $this->roleService->isBuiltInRole($role),
            'description' => $role->description,
            'presentation_profile' => $role->presentation_profile ?? 'CLIENT',
            'users_count' => $role->users_count ?? 0,
            'permissions' => $role->permissions
                ->map(fn (Permission $permission) => $this->permissionPayload($permission))
                ->values(),
            'created_at' => $role->created_at?->toISOString(),
            'updated_at' => $role->updated_at?->toISOString(),
        ];

        if ($role->relationLoaded('users')) {
            $payload['users'] = $role->users->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
            ])->values();
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function permissionPayload(Permission $permission): array
    {
        $group = $permission->relationLoaded('group') ? $permission->group : null;

        return [
            'id' => $permission->id,
            'name' => $permission->display_name ?: $permission->name,
            'slug' => $permission->name,
            'description' => $permission->description,
            'group' => $group ? [
                'id' => $group->id,
                'key' => $group->key,
                'name' => $group->name,
                'sort_order' => $group->sort_order,
            ] : null,
            'created_at' => $permission->created_at?->toISOString(),
            'updated_at' => $permission->updated_at?->toISOString(),
        ];
    }
}