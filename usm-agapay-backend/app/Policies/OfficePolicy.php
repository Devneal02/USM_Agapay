<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Policies\Concerns\PolicyHelpers;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

class OfficePolicy
{
    use PolicyHelpers;

    public function view(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.view'), 'permission_denied')
            ->response();
    }

    public function create(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.create'), 'permission_denied')
            ->denyIf($user->isClient(), 'clients_cannot_create_offices')
            ->response();
    }

    public function edit(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.edit'), 'permission_denied')
            ->denyIf($office && ! $this->managesOffice($user, $office), 'office_mismatch')
            ->response();
    }

    public function update(User $user, ?Office $office = null): Response
    {
        return $this->edit($user, $office);
    }

    public function delete(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.delete'), 'permission_denied')
            ->denyIf(! $user->hasRole('system_admin'), 'only_system_admin_can_delete_offices')
            ->response();
    }

    public function viewSchedule(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.schedule.view'), 'permission_denied')
            ->denyIf(! $this->isStaffRole($user), 'staff_only')
            ->response();
    }

    public function editSchedule(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.schedule.edit'), 'permission_denied')
            ->denyIf(! $this->isStaffRole($user), 'staff_only')
            ->response();
    }
}
