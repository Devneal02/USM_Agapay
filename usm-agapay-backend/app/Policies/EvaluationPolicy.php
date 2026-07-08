<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\TicketEvaluation;

class EvaluationPolicy
{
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
        return $user->hasPermissionTo('evaluations.results.view');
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