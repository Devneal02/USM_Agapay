<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;

class OfficePolicy
{
    /**
     * Determine whether the user can view any offices.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the office.
     */
    public function view(User $user, Office $office): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create an office.
     */
    public function create(User $user): bool
    {
        return $user->isSystemAdmin();
    }

    /**
     * Determine whether the user can update the office.
     */
    public function update(User $user, Office $office): bool
    {
        if ($user->isSystemAdmin()) {
            return true;
        }

        return $user->isOfficeAdmin() && $user->canManageOffice($office);
    }

    /**
     * Determine whether the user can delete the office.
     */
    public function delete(User $user, Office $office): bool
    {
        return $user->isSystemAdmin();
    }

    /**
     * Determine whether the user can manage service-staff assignments
     * for this office (assign, remove, list).
     */
    public function manageStaff(User $user, Office $office): bool
    {
        if ($user->isSystemAdmin()) {
            return true;
        }

        return $user->isOfficeAdmin() && $user->canManageOffice($office);
    }
}