<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Ticket\Models\Ticket;
use App\Policies\Concerns\PolicyHelpers;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

class EvaluationPolicy
{
    use PolicyHelpers;

    public function submit(User $user, ?Ticket $ticket = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.submit'), 'permission_denied')
            ->denyIf(! $user->isClient(), 'only_clients_can_submit_evaluations')
            ->response();
    }

    public function viewResults(User $user): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.results.view'), 'permission_denied')
            ->denyIf($user->isClient(), 'clients_cannot_view_results')
            ->response();
    }

    /**
     * Determine whether the user can view any evaluations.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('evaluations.results.view');
    }

    /**
     * Determine whether the user can view the evaluation.
     */
    public function view(User $user, TicketEvaluation $evaluation): bool
    {
        if ($user->hasPermissionTo('evaluations.results.view')) {
            return true;
        }

        if ($user->isClient()) {
            return $evaluation->client_id === $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can create an evaluation.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('evaluations.submit');
    }

    /**
     * Determine whether the user can update the evaluation.
     */
    public function update(User $user, TicketEvaluation $evaluation): bool
    {
        return $user->hasPermissionTo('evaluations.results.view') && ! $user->isClient();
    }

    /**
     * Determine whether the user can delete the evaluation.
     */
    public function delete(User $user, TicketEvaluation $evaluation): bool
    {
        return false; // Only system admin should delete via Gate::before
    }
}