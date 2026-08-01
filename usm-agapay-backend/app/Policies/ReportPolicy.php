<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Policies\Concerns\PolicyHelpers;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

class ReportPolicy
{
    use PolicyHelpers;

    public function view(User $user): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('reports.view'), 'permission_denied')
            ->denyIf(! $this->isStaffRole($user), 'staff_only')
            ->response();
    }

    public function export(User $user): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('reports.export'), 'permission_denied')
            ->denyIf(! $this->isStaffRole($user), 'staff_only')
            ->response();
    }
}
