<?php

namespace App\Http\Controllers\SystemAdmin;

use App\Domain\Auth\Models\PermissionDependency;
use App\Domain\Auth\Services\RoleService;
use App\Http\Controllers\Controller;
use App\Http\Requests\SystemAdmin\DuplicateRoleRequest;
use App\Http\Requests\SystemAdmin\StoreRoleRequest;
use App\Http\Requests\SystemAdmin\UpdateRoleRequest;
use Illuminate\Http\JsonResponse;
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
        $roles = Role::where('guard_name', 'web')
            ->with(['permissions' => function ($query) {
                $query->where('guard_name', 'web');
            }])
            ->withCount('users')->orderBy('name')->get();

        return response()->json(['data' => $roles->map(fn (Role $role) => $this->rolePayload($role))->values()]);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json(['data' => $this->rolePayload($role->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }]))]);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $role = $this->roleService->updatePermissions($role, $request->validated(), $request);

        return response()->json(['data' => $this->rolePayload($role->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }]))]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $data = $request->validated();

        $slug = str($data['name'])->snake()->lower()->replace(' ', '_')->toString();
        $originalSlug = $slug;
        $counter = 1;
        while (Role::where('name', $slug)->where('guard_name', 'web')->exists()) {
            $slug = $originalSlug . '_' . $counter++;
        }

        $role = DB::transaction(function () use ($slug, $data) {
            $role = Role::create([
                'name' => $slug,
                'display_name' => $data['name'],
                'description' => $data['description'] ?? null,
                'guard_name' => 'web',
            ]);

            if (! empty($data['permissions'])) {
                $permissions = Permission::where('guard_name', 'web')
                    ->whereIn('name', $data['permissions'])
                    ->get();
                $role->syncPermissions($permissions);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            return $role;
        });

        $role->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }]);

        return response()->json(['data' => $this->rolePayload($role)], 201);
    }

    public function destroy(Role $role): JsonResponse
    {
        $protected = ['client', 'service_staff', 'office_admin', 'system_admin'];
        if (in_array($role->name, $protected, true)) {
            abort(403, 'System roles cannot be deleted.');
        }

        if ($role->users()->count() > 0) {
            abort(409, 'Cannot delete a role that is assigned to users. Reassign users first.');
        }

        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['message' => 'Role deleted.']);
    }

    public function duplicate(DuplicateRoleRequest $request, Role $role): JsonResponse
    {
        $data = $request->validated();

        $slug = str($data['name'])->snake()->lower()->replace(' ', '_')->toString();
        $originalSlug = $slug;
        $counter = 1;
        while (Role::where('name', $slug)->where('guard_name', 'web')->exists()) {
            $slug = $originalSlug . '_' . $counter++;
        }

        $role->load('permissions');

        $newRole = DB::transaction(function () use ($slug, $data, $role) {
            $newRole = Role::create([
                'name' => $slug,
                'display_name' => $data['name'],
                'description' => $data['description'] ?? "Duplicate of {$role->display_name}",
                'guard_name' => 'web',
            ]);

            if ($role->permissions->isNotEmpty()) {
                $newRole->syncPermissions($role->permissions);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            return $newRole;
        });

        $newRole->load(['permissions' => function ($query) {
            $query->where('guard_name', 'web');
        }]);

        return response()->json(['data' => $this->rolePayload($newRole)], 201);
    }

    public function permissions(): JsonResponse
    {
        $permissions = Permission::where('guard_name', 'web')
            ->with('group')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $permissions->map(fn (Permission $permission) => $this->permissionPayload($permission))->values()]);
    }

    public function dependencies(): JsonResponse
    {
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
        return [
            'id' => $role->id,
            'name' => $role->display_name ?: $role->name,
            'slug' => $role->name,
            'description' => $role->description,
            'users_count' => $role->users_count ?? 0,
            'permissions' => $role->permissions
                ->map(fn (Permission $permission) => $this->permissionPayload($permission))
                ->values(),
            'created_at' => $role->created_at?->toISOString(),
            'updated_at' => $role->updated_at?->toISOString(),
        ];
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