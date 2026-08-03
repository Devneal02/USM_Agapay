<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

class ReportPolicy
{
    public function view(User $user): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('reports.view'), 'permission_denied')
            ->response();
    }

    public function export(User $user): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('reports.export'), 'permission_denied')
            ->response();
    }
}
