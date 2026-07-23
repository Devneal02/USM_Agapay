<?php

namespace App\Http\Controllers\SystemAdmin;

use App\Domain\Auth\Models\PermissionDependency;
use App\Domain\Auth\Services\RoleService;
use App\Http\Controllers\Controller;
use App\Http\Requests\SystemAdmin\UpdateRoleRequest;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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