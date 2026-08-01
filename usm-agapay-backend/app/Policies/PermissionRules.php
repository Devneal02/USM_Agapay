<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

/**
 * Centralized per-permission rule registry.
 *
 * Maps each resource-contextual permission to the policy method that owns
 * its rule. Permissions not listed here are permission-only checks.
 */
final class PermissionRules
{
    public const RULES = [
        // Tickets
        'tickets.view' => [TicketPolicy::class, 'view'],
        'tickets.create' => [TicketPolicy::class, 'create'],
        'tickets.open' => [TicketPolicy::class, 'open'],
        'tickets.assign' => [TicketPolicy::class, 'assign'],
        'tickets.transfer' => [TicketPolicy::class, 'transfer'],
        'tickets.resolve' => [TicketPolicy::class, 'resolve'],
        'tickets.cancel' => [TicketPolicy::class, 'cancel'],
        'tickets.comment' => [TicketPolicy::class, 'comment'],
        'tickets.add.attachments' => [TicketPolicy::class, 'addAttachments'],
        'tickets.evaluate' => [TicketPolicy::class, 'evaluate'],

        // Offices
        'offices.create' => [OfficePolicy::class, 'create'],
        'offices.edit' => [OfficePolicy::class, 'edit'],
        'offices.delete' => [OfficePolicy::class, 'delete'],
        'offices.schedule.view' => [OfficePolicy::class, 'viewSchedule'],
        'offices.schedule.edit' => [OfficePolicy::class, 'editSchedule'],

        // Staff
        'office.staff.view' => [UserPolicy::class, 'viewStaff'],
        'office.staff.add' => [UserPolicy::class, 'addStaff'],
        'office.staff.remove' => [UserPolicy::class, 'removeStaff'],

        // Services
        'office.services.create' => [ServicePolicy::class, 'create'],
        'office.services.edit' => [ServicePolicy::class, 'edit'],
        'office.services.delete' => [ServicePolicy::class, 'delete'],

        // Evaluations
        'evaluations.view' => [EvaluationTemplatePolicy::class, 'view'],
        'evaluations.submit' => [EvaluationPolicy::class, 'submit'],
        'evaluations.template.create' => [EvaluationTemplatePolicy::class, 'createTemplate'],
        'evaluations.template.edit' => [EvaluationTemplatePolicy::class, 'editTemplate'],
        'evaluations.template.delete' => [EvaluationTemplatePolicy::class, 'deleteTemplate'],
        'evaluations.template.assign' => [EvaluationTemplatePolicy::class, 'assignTemplate'],
        'evaluations.results.view' => [EvaluationPolicy::class, 'viewResults'],

        // Reports
        'reports.view' => [ReportPolicy::class, 'view'],
        'reports.export' => [ReportPolicy::class, 'export'],
    ];

    public static function for(string $permission): ?array
    {
        return self::RULES[$permission] ?? null;
    }
}
