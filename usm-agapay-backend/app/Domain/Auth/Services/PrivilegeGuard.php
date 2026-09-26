<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Permission\Models\Role;

/** Limits delegated administration independently of the system-admin Gate bypass. */
class PrivilegeGuard
{
    public function permissions(User $actor, array $permissions): void
    {
        if ($actor->isSystemAdmin()) {
            return;
        }

        $resolved = app(PermissionDependencyService::class)->resolveDependencies($permissions);
        if (array_diff($resolved, $actor->getAllPermissions()->pluck('name')->all())) {
            throw new AuthorizationException('You cannot manage privileges you do not hold.');
        }
    }

    public function user(User $actor, User $target): void
    {
        if (! $actor->isSystemAdmin() && $target->isSystemAdmin()) {
            throw new AuthorizationException('Only system administrators may manage this account.');
        }
        $this->permissions($actor, $target->getAllPermissions()->pluck('name')->all());
    }

    public function role(User $actor, Role|string $role): void
    {
        $role = is_string($role) ? Role::findByName($role, 'web') : $role;
        if (! $actor->isSystemAdmin() && $role->name === 'system_admin') {
            throw new AuthorizationException('Only system administrators may manage this role.');
        }
        $this->permissions($actor, $role->permissions()->pluck('name')->all());
    }
}
