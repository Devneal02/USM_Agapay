<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\AuthorizationResult;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Services\OfficeScheduleService;
use App\Domain\Service\Models\Service;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Database\Eloquent\Model;

/**
 * AuthorizationService
 *
 * Centralized authorization that checks BOTH Spatie permissions AND
 * business logic constraints in a single call.
 *
 * Layer 1: Spatie permission check (hasPermissionTo)
 * Layer 2: Business constraints (office membership, ticket state, role, identity)
 */
class AuthorizationService
{
    private const TERMINAL_STATUSES = [
        'closed',
        'cancelled_by_client',
        'cancelled_by_office',
    ];

    private const NON_TRANSFERABLE_STATUSES = [
        'resolved',
        'waiting_for_evaluation',
        'closed',
        'cancelled_by_client',
        'cancelled_by_office',
    ];

    private const STAFF_ROLES = ['service_staff', 'office_admin', 'system_admin'];

    public function __construct(
        private readonly OfficeScheduleService $officeSchedule,
    ) {}

    /**
     * Check if a user can perform an action on a resource.
     *
     * @param  string  $permission  The Spatie permission slug (e.g., 'tickets.assign')
     * @param  Model|null  $resource  The resource being acted upon (optional for global checks)
     */
    public function can(User $user, string $permission, ?Model $resource = null): AuthorizationResult
    {
        // System admin bypasses all checks
        if ($user->hasRole('system_admin')) {
            return AuthorizationResult::allowed(['bypass' => 'system_admin']);
        }

        // Layer 1: Spatie permission check
        if (! $user->hasPermissionTo($permission)) {
            return AuthorizationResult::denied('permission_denied');
        }

        // Layer 2: Business constraints (resource-specific)
        return match ($permission) {
            // Tickets
            'tickets.view' => $this->checkTicketView($user, $resource),
            'tickets.view.all' => AuthorizationResult::allowed(),
            'tickets.create' => $this->checkTicketCreate($user, $resource),
            'tickets.open' => $this->checkTicketOpen($user, $resource),
            'tickets.assign' => $this->checkTicketAssign($user, $resource),
            'tickets.transfer' => $this->checkTicketTransfer($user, $resource),
            'tickets.resolve' => $this->checkTicketResolve($user, $resource),
            'tickets.cancel' => $this->checkTicketCancel($user, $resource),
            'tickets.comment' => $this->checkTicketComment($user, $resource),
            'tickets.add.attachments' => $this->checkTicketAttachment($user, $resource),
            'tickets.evaluate' => $this->checkTicketEvaluate($user, $resource),

            // Offices
            'offices.view' => $this->checkOfficesView($user, $resource),
            'offices.create' => $this->checkOfficesCreate($user, $resource),
            'offices.edit' => $this->checkOfficesEdit($user, $resource),
            'offices.delete' => $this->checkOfficesDelete($user, $resource),
            'offices.schedule.view' => $this->checkOfficesScheduleView($user, $resource),
            'offices.schedule.edit' => $this->checkOfficesScheduleEdit($user, $resource),

            // Staff
            'office.staff.view' => $this->checkStaffView($user, $resource),
            'office.staff.add' => $this->checkStaffAdd($user, $resource),
            'office.staff.remove' => $this->checkStaffRemove($user, $resource),

            // Services
            'office.services.view' => $this->checkServicesView($user, $resource),
            'office.services.view.all' => AuthorizationResult::allowed(),
            'office.services.create' => $this->checkServicesCreate($user, $resource),
            'office.services.edit' => $this->checkServicesEdit($user, $resource),
            'office.services.delete' => $this->checkServicesDelete($user, $resource),

            // Users
            'users.view' => $this->checkUsersView($user, $resource),
            'users.edit' => $this->checkUsersEdit($user, $resource),
            'users.delete' => $this->checkUsersDelete($user, $resource),

            // Evaluations
            'evaluations.view' => $this->checkEvaluationsView($user, $resource),
            'evaluations.submit' => $this->checkEvaluationsSubmit($user, $resource),
            'evaluations.template.create' => $this->checkEvaluationsTemplateCreate($user, $resource),
            'evaluations.template.edit' => $this->checkEvaluationsTemplateEdit($user, $resource),
            'evaluations.template.delete' => $this->checkEvaluationsTemplateDelete($user, $resource),
            'evaluations.template.assign' => $this->checkEvaluationsTemplateAssign($user, $resource),
            'evaluations.results.view' => $this->checkEvaluationsResultsView($user, $resource),

            // Reports
            'reports.view' => $this->checkReportsView($user, $resource),
            'reports.export' => $this->checkReportsExport($user, $resource),

            // Permissions
            'permissions.view' => $this->checkPermissionsView($user, $resource),
            'permissions.edit' => $this->checkPermissionsEdit($user, $resource),

            // Default: permission-only check (no extra business logic)
            default => AuthorizationResult::allowed(),
        };
    }

    /**
     * Check multiple permissions at once for a resource.
     *
     * @param  array<string>  $permissions
     * @return array<string, AuthorizationResult>
     */
    public function canAny(User $user, array $permissions, ?Model $resource = null): array
    {
        $results = [];
        foreach ($permissions as $permission) {
            $results[$permission] = $this->can($user, $permission, $resource);
        }

        return $results;
    }

    // ── Ticket-specific authorization methods ───────────────────────────

    private function checkTicketView(User $user, ?Ticket $ticket): AuthorizationResult
    {
        if (! $ticket) {
            return AuthorizationResult::allowed();
        }

        if ($user->isClient()) {
            if ((int) $ticket->client_id !== (int) $user->id) {
                return AuthorizationResult::denied('not_ticket_owner');
            }
        }

        return AuthorizationResult::allowed();
    }

    private function checkTicketCreate(User $user, ?Ticket $ticket = null): AuthorizationResult
    {
        if (! $user->isClient()) {
            return AuthorizationResult::denied('only_clients_can_create_tickets');
        }

        return AuthorizationResult::allowed();
    }

    private function checkTicketOpen(User $user, ?Ticket $ticket): AuthorizationResult
    {
        if (! $ticket) {
            return AuthorizationResult::allowed();
        }

        if (! $this->userBelongsToOffice($user, $ticket->current_office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        if ($ticket->status !== 'submitted') {
            return AuthorizationResult::denied('invalid_status', [
                'current_status' => $ticket->status,
                'required_status' => 'submitted',
            ]);
        }

        return AuthorizationResult::allowed();
    }

    private function checkTicketAssign(User $user, ?Ticket $ticket): AuthorizationResult
    {
        if (! $ticket) {
            return AuthorizationResult::allowed();
        }

        if (! $this->userBelongsToOffice($user, $ticket->current_office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        // Mirrors AssignmentService::ASSIGNABLE_STATUSES (submitted, open).
        if (! in_array($ticket->status, ['submitted', 'open'], true)) {
            return AuthorizationResult::denied('invalid_status', [
                'current_status' => $ticket->status,
                'required_status' => 'submitted or open',
            ]);
        }

        // Mirrors AssignmentService: a ticket with an existing assignment
        // must go through reassign, not assign.
        if ($ticket->assignment()->exists()) {
            return AuthorizationResult::denied('already_assigned');
        }

        return AuthorizationResult::allowed();
    }

    private function checkTicketTransfer(User $user, ?Ticket $ticket): AuthorizationResult
    {
        if (! $ticket) {
            return AuthorizationResult::allowed();
        }

        if (! $this->userBelongsToOffice($user, $ticket->current_office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        if (in_array($ticket->status, self::NON_TRANSFERABLE_STATUSES, true)) {
            return AuthorizationResult::denied('invalid_status', [
                'current_status' => $ticket->status,
                'blocked_statuses' => self::NON_TRANSFERABLE_STATUSES,
            ]);
        }

        return AuthorizationResult::allowed();
    }

    private function checkTicketResolve(User $user, ?Ticket $ticket): AuthorizationResult
    {
        if (! $ticket) {
            return AuthorizationResult::allowed();
        }

        if (! $this->userBelongsToOffice($user, $ticket->current_office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        if ($ticket->status !== 'in_progress') {
            return AuthorizationResult::denied('invalid_status', [
                'current_status' => $ticket->status,
                'required_status' => 'in_progress',
            ]);
        }

        $assignment = $ticket->assignment;
        if (! $assignment || (int) $assignment->staff_id !== (int) $user->id) {
            if (! $user->hasRole('office_admin')) {
                return AuthorizationResult::denied('not_assigned_staff');
            }
        }

        return AuthorizationResult::allowed();
    }

    private function checkTicketCancel(User $user, ?Ticket $ticket): AuthorizationResult
    {
        if (! $ticket) {
            return AuthorizationResult::allowed();
        }

        if ($user->isClient()) {
            if ((int) $ticket->client_id !== (int) $user->id) {
                return AuthorizationResult::denied('not_ticket_owner');
            }

            return AuthorizationResult::allowed();
        }

        if (! $this->userBelongsToOffice($user, $ticket->current_office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        if (in_array($ticket->status, self::TERMINAL_STATUSES, true)) {
            return AuthorizationResult::denied('invalid_status', [
                'current_status' => $ticket->status,
                'blocked_statuses' => self::TERMINAL_STATUSES,
            ]);
        }

        return AuthorizationResult::allowed();
    }

    private function checkTicketComment(User $user, ?Ticket $ticket): AuthorizationResult
    {
        if (! $ticket) {
            return AuthorizationResult::allowed();
        }

        if ($user->isClient()) {
            if ((int) $ticket->client_id !== (int) $user->id) {
                return AuthorizationResult::denied('not_ticket_owner');
            }

            if (in_array($ticket->status, self::TERMINAL_STATUSES, true)) {
                return AuthorizationResult::denied('ticket_closed');
            }

            return AuthorizationResult::allowed();
        }

        if ($user->isOfficeAdmin()) {
            if (! $this->userBelongsToOffice($user, $ticket->current_office_id)) {
                return AuthorizationResult::denied('office_mismatch');
            }

            if (in_array($ticket->status, self::TERMINAL_STATUSES, true)) {
                return AuthorizationResult::denied('ticket_closed');
            }

            return AuthorizationResult::allowed();
        }

        if ($user->role === 'service_staff') {
            if (! $this->userBelongsToOffice($user, $ticket->current_office_id)) {
                return AuthorizationResult::denied('office_mismatch');
            }

            if (in_array($ticket->status, self::TERMINAL_STATUSES, true)) {
                return AuthorizationResult::denied('ticket_closed');
            }

            $isAssignedStaff = $ticket->assignment && (int) $ticket->assignment->staff_id === (int) $user->id;

            if (! $isAssignedStaff) {
                return AuthorizationResult::denied('not_assigned_staff');
            }

            return AuthorizationResult::allowed();
        }

        return AuthorizationResult::denied('insufficient_role');
    }

    private function checkTicketAttachment(User $user, ?Ticket $ticket): AuthorizationResult
    {
        return $this->checkTicketComment($user, $ticket);
    }

    private function checkTicketEvaluate(User $user, ?Ticket $ticket): AuthorizationResult
    {
        if (! $ticket) {
            return AuthorizationResult::allowed();
        }

        if (! $user->isClient()) {
            return AuthorizationResult::denied('only_clients_can_evaluate');
        }

        if ((int) $ticket->client_id !== (int) $user->id) {
            return AuthorizationResult::denied('not_ticket_owner');
        }

        if ($ticket->status !== 'waiting_for_evaluation') {
            return AuthorizationResult::denied('invalid_status', [
                'current_status' => $ticket->status,
                'required_status' => 'waiting_for_evaluation',
            ]);
        }

        if ($ticket->evaluation()->exists()) {
            return AuthorizationResult::denied('already_evaluated');
        }

        return AuthorizationResult::allowed();
    }

    // ── Office-specific authorization methods ───────────────────────────

    private function checkOfficesView(User $user, ?Office $office): AuthorizationResult
    {
        // No business constraint beyond permission check
        return AuthorizationResult::allowed();
    }

    private function checkOfficesCreate(User $user, ?Office $office): AuthorizationResult
    {
        // Only staff roles can create offices
        if ($user->isClient()) {
            return AuthorizationResult::denied('clients_cannot_create_offices');
        }

        return AuthorizationResult::allowed();
    }

    private function checkOfficesEdit(User $user, ?Office $office): AuthorizationResult
    {
        if (! $office) {
            return AuthorizationResult::allowed();
        }

        // Must be able to manage this office
        if (! $user->canManageOffice($office)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        return AuthorizationResult::allowed();
    }

    private function checkOfficesDelete(User $user, ?Office $office): AuthorizationResult
    {
        // Only system admin can delete offices (enforced by policy)
        // This is a hard role gate
        return AuthorizationResult::denied('only_system_admin_can_delete_offices');
    }

    private function checkOfficesScheduleView(User $user, ?Office $office): AuthorizationResult
    {
        // Must be a staff role
        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return AuthorizationResult::denied('staff_only');
        }

        return AuthorizationResult::allowed();
    }

    private function checkOfficesScheduleEdit(User $user, ?Office $office): AuthorizationResult
    {
        // Must be office admin, service staff, or system admin
        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return AuthorizationResult::denied('staff_only');
        }

        return AuthorizationResult::allowed();
    }

    // ── Staff-specific authorization methods ────────────────────────────

    private function checkStaffView(User $user, ?User $staff): AuthorizationResult
    {
        // Must be a staff role
        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return AuthorizationResult::denied('staff_only');
        }

        return AuthorizationResult::allowed();
    }

    private function checkStaffAdd(User $user, ?User $staff): AuthorizationResult
    {
        // Must be office admin or system admin
        if (! $user->isOfficeAdmin() && ! $user->hasRole('system_admin')) {
            return AuthorizationResult::denied('office_admin_only');
        }

        return AuthorizationResult::allowed();
    }

    private function checkStaffRemove(User $user, ?User $staff): AuthorizationResult
    {
        // Must be office admin or system admin
        if (! $user->isOfficeAdmin() && ! $user->hasRole('system_admin')) {
            return AuthorizationResult::denied('office_admin_only');
        }

        return AuthorizationResult::allowed();
    }

    // ── Service-specific authorization methods ──────────────────────────

    private function checkServicesView(User $user, ?Service $service): AuthorizationResult
    {
        // No business constraint beyond permission check
        return AuthorizationResult::allowed();
    }

    private function checkServicesCreate(User $user, ?Service $service): AuthorizationResult
    {
        // Must be staff role (not client)
        if ($user->isClient()) {
            return AuthorizationResult::denied('clients_cannot_create_services');
        }

        return AuthorizationResult::allowed();
    }

    private function checkServicesEdit(User $user, ?Service $service): AuthorizationResult
    {
        if (! $service) {
            return AuthorizationResult::allowed();
        }

        // Must be able to manage the service's office
        if (! $user->canManageOffice($service->office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        return AuthorizationResult::allowed();
    }

    private function checkServicesDelete(User $user, ?Service $service): AuthorizationResult
    {
        if (! $service) {
            return AuthorizationResult::allowed();
        }

        // Must be able to manage the service's office
        if (! $user->canManageOffice($service->office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        return AuthorizationResult::allowed();
    }

    // ── User-specific authorization methods ─────────────────────────────

    private function checkUsersView(User $user, ?User $target): AuthorizationResult
    {
        // No business constraint beyond permission check
        return AuthorizationResult::allowed();
    }

    private function checkUsersEdit(User $user, ?User $target): AuthorizationResult
    {
        // No business constraint beyond permission check
        return AuthorizationResult::allowed();
    }

    private function checkUsersDelete(User $user, ?User $target): AuthorizationResult
    {
        // No business constraint beyond permission check
        return AuthorizationResult::allowed();
    }

    // ── Evaluation-specific authorization methods ───────────────────────

    private function checkEvaluationsView(User $user, ?EvaluationTemplate $template): AuthorizationResult
    {
        // Clients cannot view evaluation templates
        if ($user->isClient()) {
            return AuthorizationResult::denied('clients_cannot_view_templates');
        }

        return AuthorizationResult::allowed();
    }

    private function checkEvaluationsSubmit(User $user, ?Ticket $ticket): AuthorizationResult
    {
        // Only clients can submit evaluations
        if (! $user->isClient()) {
            return AuthorizationResult::denied('only_clients_can_submit_evaluations');
        }

        return AuthorizationResult::allowed();
    }

    private function checkEvaluationsTemplateCreate(User $user, ?EvaluationTemplate $template): AuthorizationResult
    {
        // Clients cannot create templates
        if ($user->isClient()) {
            return AuthorizationResult::denied('clients_cannot_create_templates');
        }

        return AuthorizationResult::allowed();
    }

    private function checkEvaluationsTemplateEdit(User $user, ?EvaluationTemplate $template): AuthorizationResult
    {
        if (! $template) {
            return AuthorizationResult::allowed();
        }

        // Clients cannot edit templates
        if ($user->isClient()) {
            return AuthorizationResult::denied('clients_cannot_edit_templates');
        }

        // Must be able to manage the template's office
        if (! $user->canManageOffice($template->office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        return AuthorizationResult::allowed();
    }

    private function checkEvaluationsTemplateDelete(User $user, ?EvaluationTemplate $template): AuthorizationResult
    {
        if (! $template) {
            return AuthorizationResult::allowed();
        }

        // Clients cannot delete templates
        if ($user->isClient()) {
            return AuthorizationResult::denied('clients_cannot_delete_templates');
        }

        // Must be able to manage the template's office
        if (! $user->canManageOffice($template->office_id)) {
            return AuthorizationResult::denied('office_mismatch');
        }

        return AuthorizationResult::allowed();
    }

    private function checkEvaluationsTemplateAssign(User $user, ?EvaluationTemplate $template): AuthorizationResult
    {
        // Clients cannot assign templates
        if ($user->isClient()) {
            return AuthorizationResult::denied('clients_cannot_assign_templates');
        }

        return AuthorizationResult::allowed();
    }

    private function checkEvaluationsResultsView(User $user, ?Ticket $ticket): AuthorizationResult
    {
        // Clients cannot view evaluation results (admin panel)
        if ($user->isClient()) {
            return AuthorizationResult::denied('clients_cannot_view_results');
        }

        return AuthorizationResult::allowed();
    }

    // ── Report-specific authorization methods ───────────────────────────

    private function checkReportsView(User $user, ?Ticket $ticket): AuthorizationResult
    {
        // Must be a staff role
        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return AuthorizationResult::denied('staff_only');
        }

        return AuthorizationResult::allowed();
    }

    private function checkReportsExport(User $user, ?Ticket $ticket): AuthorizationResult
    {
        // Must be a staff role
        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return AuthorizationResult::denied('staff_only');
        }

        return AuthorizationResult::allowed();
    }

    // ── Permission-specific authorization methods ───────────────────────

    private function checkPermissionsView(User $user, ?Model $resource): AuthorizationResult
    {
        // No business constraint beyond permission check
        return AuthorizationResult::allowed();
    }

    private function checkPermissionsEdit(User $user, ?Model $resource): AuthorizationResult
    {
        // No business constraint beyond permission check
        return AuthorizationResult::allowed();
    }

    // ── Helper methods ──────────────────────────────────────────────────

    private function userBelongsToOffice(User $user, int $officeId): bool
    {
        return $user->offices()->whereKey($officeId)->exists();
    }
}
