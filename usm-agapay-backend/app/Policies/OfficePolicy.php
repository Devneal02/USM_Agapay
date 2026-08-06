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

    public function viewAny(User $user): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.view'), 'permission_denied')
            ->response();
    }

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
            ->response();
    }

    public function viewStaff(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.staff.view'), 'permission_denied')
            ->denyIf($office && ! $this->managesOffice($user, $office), 'office_mismatch')
            ->response();
    }

    public function addStaff(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.staff.add'), 'permission_denied')
            ->denyIf($office && ! $this->managesOffice($user, $office), 'office_mismatch')
            ->response();
    }

    public function removeStaff(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.staff.remove'), 'permission_denied')
            ->denyIf($office && ! $this->managesOffice($user, $office), 'office_mismatch')
            ->response();
    }

    public function viewSchedule(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.schedule.view'), 'permission_denied')
            ->response();
    }

    public function editSchedule(User $user, ?Office $office = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('offices.schedule.edit'), 'permission_denied')
            ->response();
    }
}
