<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Policies\Concerns\PolicyHelpers;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    use PolicyHelpers;

    /**
     * Determine whether the user can view any users.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('users.view');
    }

    public function viewStaff(User $user, ?User $staff = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.staff.view'), 'permission_denied')
            ->denyIf(! $this->isStaffRole($user), 'staff_only')
            ->response();
    }

    public function addStaff(User $user, ?User $staff = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.staff.add'), 'permission_denied')
            ->denyIf(! $user->isOfficeAdmin(), 'office_admin_only')
            ->response();
    }

    public function removeStaff(User $user, ?User $staff = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.staff.remove'), 'permission_denied')
            ->denyIf(! $user->isOfficeAdmin(), 'office_admin_only')
            ->response();
    }

    /**
     * Determine whether the user can view the user.
     */
    public function view(User $user, User $targetUser): bool
    {
        return $user->hasPermissionTo('users.view');
    }

    /**
     * Determine whether the user can create a user.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('users.edit');
    }

    /**
     * Determine whether the user can update the user.
     */
    public function update(User $user, User $targetUser): bool
    {
        return $user->hasPermissionTo('users.edit');
    }

    /**
     * Determine whether the user can delete the user.
     */
    public function delete(User $user, User $targetUser): bool
    {
        return $user->hasPermissionTo('users.delete');
    }

    /**
     * Determine whether the user can impersonate the target user.
     *
     * System admins can never be impersonated, and suspended or
     * disabled accounts cannot be entered.
     */
    public function impersonate(User $user, User $targetUser): bool
    {
        if (! $user->hasPermissionTo('users.impersonate')) {
            return false;
        }

        if ($user->is($targetUser)) {
            return false;
        }

        if ($targetUser->hasRole('system_admin')) {
            return false;
        }

        if ($targetUser->isSuspended() || $targetUser->isDisabled()) {
            return false;
        }

        return true;
    }
}