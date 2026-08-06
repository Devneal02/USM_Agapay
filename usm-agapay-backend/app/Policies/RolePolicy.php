<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Authorization for role catalogue reads and role management mutations.
 *
 * Read endpoints are governed by `permissions.view`, mutations by the
 * granular `roles.*` permissions. Each RoleController action authorizes
 * against these methods so policy enforcement never relies on route
 * middleware alone.
 */
class RolePolicy
{
    /**
     * Determine whether the user can view roles.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('permissions.view');
    }

    /**
     * Determine whether the user can view a specific role.
     */
    public function view(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('permissions.view');
    }

    /**
     * Determine whether the user can create a role.
     */
    public function store(User $user): bool
    {
        return $user->hasPermissionTo('roles.create');
    }

    /**
     * Determine whether the user can update a role.
     */
    public function update(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.edit');
    }

    /**
     * Determine whether the user can delete a role.
     */
    public function delete(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.delete');
    }

    /**
     * Determine whether the user can clone a role.
     */
    public function clone(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.clone');
    }

    /**
     * Determine whether the user can restore a role's default permissions.
     */
    public function restoreDefaults(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.restore');
    }
}
