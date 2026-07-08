<?php

namespace App\Http\Controllers\SystemAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): JsonResponse
    {
        $roles = Role::where('guard_name', 'web')
            ->with(['permissions' => function($query) {
                $query->where('guard_name', 'web');
            }])
            ->withCount('users')->orderBy('name')->get();

        return response()->json(['data' => $roles->map(fn (Role $role) => $this->rolePayload($role))->values()]);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json(['data' => $this->rolePayload($role->load(['permissions' => function($query) {
            $query->where('guard_name', 'web');
        }]))]);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->update([
            'display_name' => $data['name'],
            'description' => array_key_exists('description', $data) ? $data['description'] : $role->description,
        ]);

        if (array_key_exists('permissions', $data)) {
            // Fetch permission models for the 'web' guard to avoid auto-creating sanctum permissions
            $permissions = Permission::where('guard_name', 'web')
                ->whereIn('name', $data['permissions'])
                ->get();
            $role->syncPermissions($permissions);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return response()->json(['data' => $this->rolePayload($role->load(['permissions' => function($query) {
            $query->where('guard_name', 'web');
        }]))]);
    }

    public function permissions(): JsonResponse
    {
        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get();

        return response()->json(['data' => $permissions->map(fn (Permission $permission) => $this->permissionPayload($permission))->values()]);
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
        return [
            'id' => $permission->id,
            'name' => $permission->display_name ?: $permission->name,
            'slug' => $permission->name,
            'description' => $permission->description,
            'created_at' => $permission->created_at?->toISOString(),
            'updated_at' => $permission->updated_at?->toISOString(),
        ];
    }
}
