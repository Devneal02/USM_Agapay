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

    public function view(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.view'), 'permission_denied')
            ->denyIf($user->isClient(), 'clients_cannot_view_templates')
            ->response();
    }

    public function createTemplate(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.template.create'), 'permission_denied')
            ->denyIf($user->isClient(), 'clients_cannot_create_templates')
            ->response();
    }

    public function editTemplate(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.template.edit'), 'permission_denied')
            ->denyIf($user->isClient(), 'clients_cannot_edit_templates')
            ->denyIf($template && ! $this->managesOffice($user, $template->office_id), 'office_mismatch')
            ->response();
    }

    public function deleteTemplate(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.template.delete'), 'permission_denied')
            ->denyIf($user->isClient(), 'clients_cannot_delete_templates')
            ->denyIf($template && ! $this->managesOffice($user, $template->office_id), 'office_mismatch')
            ->response();
    }

    public function assignTemplate(User $user, ?EvaluationTemplate $template = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('evaluations.template.assign'), 'permission_denied')
            ->denyIf($user->isClient(), 'clients_cannot_assign_templates')
            ->response();
    }
}
