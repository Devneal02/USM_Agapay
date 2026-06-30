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
        // All authenticated users can list evaluations.
        return true;
    }

    /**
     * Determine whether the user can view the evaluation.
     */
    public function view(User $user, TicketEvaluation $evaluation): bool
    {
        // Clients can view their own evaluations; staff/admins can view all.
        if ($user->isClient()) {
            return $evaluation->client_id === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can create an evaluation.
     */
    public function create(User $user): bool
    {
        // Any authenticated user can submit an evaluation (primarily clients).
        return true;
    }

    /**
     * Determine whether the user can update the evaluation.
     */
    public function update(User $user, TicketEvaluation $evaluation): bool
    {
        return $user->isSystemAdmin();
    }

    /**
     * Determine whether the user can delete the evaluation.
     */
    public function delete(User $user, TicketEvaluation $evaluation): bool
    {
        return $user->isSystemAdmin();
    }
}