<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Service\Models\Service;

class ServicePolicy
{
    /**
     * Determine whether the user can view any services.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('office.services.view') || $user->hasPermissionTo('tickets.create');
    }

    /**
     * Determine whether the user can view the service.
     */
    public function view(User $user, Service $service): bool
    {
        return $user->hasPermissionTo('office.services.view') || $user->hasPermissionTo('tickets.create');
    }

    /**
     * Determine whether the user can create a service.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('office.services.create');
    }

    /**
     * Determine whether the user can update the service.
     */
    public function update(User $user, Service $service): bool
    {
        if ($user->isOfficeAdmin()) {
            return $user->canManageOffice($service->office_id);
        }

        return $user->hasPermissionTo('office.services.edit');
    }

    /**
     * Determine whether the user can delete the service.
     */
    public function delete(User $user, Service $service): bool
    {
        if ($user->isOfficeAdmin()) {
            return $user->canManageOffice($service->office_id);
        }

        return $user->hasPermissionTo('office.services.delete');
    }
}