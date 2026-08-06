<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Service\Models\Service;
use App\Policies\Concerns\PolicyHelpers;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

class ServicePolicy
{
    use PolicyHelpers;

    public function viewAny(User $user): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.services.view')
                && ! $user->can('office.services.view.all')
                && ! $user->can('tickets.create'), 'permission_denied')
            ->response();
    }

    public function view(User $user, ?Service $service = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.services.view')
                && ! $user->can('office.services.view.all')
                && ! $user->can('tickets.create'), 'permission_denied')
            ->response();
    }

    public function create(User $user, ?Service $service = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.services.create'), 'permission_denied')
            ->response();
    }

    public function edit(User $user, ?Service $service = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.services.edit'), 'permission_denied')
            ->denyIf($service && ! $this->managesOffice($user, $service->office_id), 'office_mismatch')
            ->response();
    }

    public function update(User $user, ?Service $service = null): Response
    {
        return $this->edit($user, $service);
    }

    public function delete(User $user, ?Service $service = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('office.services.delete'), 'permission_denied')
            ->denyIf($service && ! $this->managesOffice($user, $service->office_id), 'office_mismatch')
            ->response();
    }
}
