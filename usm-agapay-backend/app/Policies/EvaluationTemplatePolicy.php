<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;

class EvaluationTemplatePolicy
{
    /**
     * Determine whether the user can view any evaluation templates.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('evaluations.manage') && ! $user->isClient();
    }

    /**
     * Determine whether the user can view the evaluation template.
     */
    public function view(User $user, EvaluationTemplate $evaluationTemplate): bool
    {
        if ($user->hasPermissionTo('evaluations.manage')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create an evaluation template.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('evaluations.manage') && ! $user->isClient();
    }

    /**
     * Determine whether the user can update the evaluation template.
     */
    public function update(User $user, EvaluationTemplate $evaluationTemplate): bool
    {
        if ($user->hasPermissionTo('evaluations.manage') && ! $user->isClient()) {
            return $user->canManageOffice($evaluationTemplate->office_id);
        }

        return false;
    }

    /**
     * Determine whether the user can delete the evaluation template.
     */
    public function delete(User $user, EvaluationTemplate $evaluationTemplate): bool
    {
        if ($user->hasPermissionTo('evaluations.manage') && ! $user->isClient()) {
            return $user->canManageOffice($evaluationTemplate->office_id);
        }

        return false;
    }
}