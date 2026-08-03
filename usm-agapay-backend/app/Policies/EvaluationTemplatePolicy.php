<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Policies\Concerns\PolicyHelpers;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

class EvaluationTemplatePolicy
{
    use PolicyHelpers;

    public function viewAny(User $user): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.view'), 'permission_denied')
            ->response();
    }

    public function view(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.view'), 'permission_denied')
            ->response();
    }

    public function createTemplate(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.template.create'), 'permission_denied')
            ->response();
    }

    public function editTemplate(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.template.edit'), 'permission_denied')
            ->denyIf($template && ! $this->managesOffice($user, $template->office_id), 'office_mismatch')
            ->response();
    }

    public function deleteTemplate(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.template.delete'), 'permission_denied')
            ->denyIf($template && ! $this->managesOffice($user, $template->office_id), 'office_mismatch')
            ->response();
    }

    public function assignTemplate(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.template.assign'), 'permission_denied')
            ->response();
    }
}
