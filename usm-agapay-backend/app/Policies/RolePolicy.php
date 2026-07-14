<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;

class RolePolicy
{
    /**
     * Determine whether the user can view roles.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('permissions.edit');
    }

    /**
     * Determine whether the user can view a specific role.
     */
    public function view(User $user): bool
    {
        return $user->hasPermissionTo('permissions.edit');
    }

    /**
     * Determine whether the user can manage roles.
     */
    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('permissions.edit');
    }
}