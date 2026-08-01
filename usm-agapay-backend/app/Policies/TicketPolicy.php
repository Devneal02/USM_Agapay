<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Ticket\Models\Ticket;
use App\Policies\Concerns\PolicyHelpers;
use App\Policies\Support\PolicyGuard;
use Illuminate\Auth\Access\Response;

/**
 * Ticket policy.
 *
 * Each method owns a ticket permission plus its resource context
 * (ownership, office membership, assignment, ticket status) and returns
 * a Response carrying the denial reason consumed by AuthorizationService.
 */
class TicketPolicy
{
    use PolicyHelpers;

    public function view(User $user, ?Ticket $ticket = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('tickets.view'), 'permission_denied')
            ->denyIf($ticket && $user->isClient() && ! $this->isTicketOwner($user, $ticket), 'not_ticket_owner')
            ->response();
    }

    public function create(User $user, ?Ticket $ticket = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('tickets.create'), 'permission_denied')
            ->denyIf(! $user->isClient(), 'only_clients_can_create_tickets')
            ->response();
    }

    public function open(User $user, ?Ticket $ticket = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('tickets.open'), 'permission_denied')
            ->denyIf($ticket && ! $this->belongsToOffice($user, $ticket), 'office_mismatch')
            ->denyIf($ticket && $ticket->status !== 'submitted', 'invalid_status')
            ->response();
    }

    public function assign(User $user, ?Ticket $ticket = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('tickets.assign'), 'permission_denied')
            ->denyIf($ticket && ! $this->belongsToOffice($user, $ticket), 'office_mismatch')
            ->denyIf($ticket && $ticket->assignment !== null, 'already_assigned')
            ->denyIf($ticket && ! $this->ticketHasStatus($ticket, ['submitted', 'open']), 'invalid_status')
            ->response();
    }

    public function transfer(User $user, ?Ticket $ticket = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('tickets.transfer'), 'permission_denied')
            ->denyIf($ticket && ! $this->belongsToOffice($user, $ticket), 'office_mismatch')
            ->denyIf($ticket && $this->ticketHasStatus($ticket, self::NON_TRANSFERABLE_TICKET_STATUSES), 'invalid_status')
            ->response();
    }

    public function resolve(User $user, ?Ticket $ticket = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('tickets.resolve'), 'permission_denied')
            ->denyIf($ticket && ! $this->belongsToOffice($user, $ticket), 'office_mismatch')
            ->denyIf($ticket && $ticket->status !== 'in_progress', 'invalid_status')
            ->denyIf($ticket && ! $this->isAssignedStaff($user, $ticket) && ! $user->isOfficeAdmin(), 'not_assigned_staff')
            ->response();
    }

    public function cancel(User $user, ?Ticket $ticket = null): Response
    {
        $guard = (new PolicyGuard)
            ->denyIf(! $user->can('tickets.cancel'), 'permission_denied');

        if ($ticket === null || $user->isClient()) {
            return $guard
                ->denyIf($ticket && ! $this->isTicketOwner($user, $ticket), 'not_ticket_owner')
                ->response();
        }

        return $guard
            ->denyIf(! $this->belongsToOffice($user, $ticket), 'office_mismatch')
            ->denyIf($this->isTerminalStatus($ticket), 'invalid_status')
            ->response();
    }

    public function comment(User $user, ?Ticket $ticket = null): Response
    {
        $guard = (new PolicyGuard)
            ->denyIf(! $user->can('tickets.comment'), 'permission_denied');

        if ($ticket === null || $user->isClient()) {
            return $guard
                ->denyIf($ticket && ! $this->isTicketOwner($user, $ticket), 'not_ticket_owner')
                ->denyIf($ticket && $this->isTerminalStatus($ticket), 'ticket_closed')
                ->response();
        }

        if ($user->isOfficeAdmin()) {
            return $guard
                ->denyIf(! $this->belongsToOffice($user, $ticket), 'office_mismatch')
                ->denyIf($this->isTerminalStatus($ticket), 'ticket_closed')
                ->response();
        }

        if ($this->isStaffRole($user)) {
            return $guard
                ->denyIf(! $this->belongsToOffice($user, $ticket), 'office_mismatch')
                ->denyIf($this->isTerminalStatus($ticket), 'ticket_closed')
                ->denyIf(! $this->isAssignedStaff($user, $ticket), 'not_assigned_staff')
                ->response();
        }

        return $guard->denyIf(true, 'insufficient_role')->response();
    }

    public function addAttachments(User $user, ?Ticket $ticket = null): Response
    {
        return $this->comment($user, $ticket);
    }

    public function evaluate(User $user, ?Ticket $ticket = null): Response
    {
        return (new PolicyGuard)
            ->denyIf(! $user->can('tickets.evaluate'), 'permission_denied')
            ->denyIf($ticket && ! $user->isClient(), 'only_clients_can_evaluate')
            ->denyIf($ticket && ! $this->isTicketOwner($user, $ticket), 'not_ticket_owner')
            ->denyIf($ticket && $ticket->status !== 'waiting_for_evaluation', 'invalid_status')
            ->denyIf($ticket && $ticket->evaluation()->exists(), 'already_evaluated')
            ->response();
    }

    public function downloadAttachment(User $user, Ticket $ticket): Response
    {
        if ($user->isClient()) {
            return (new PolicyGuard)
                ->denyIf(! $this->isTicketOwner($user, $ticket), 'not_ticket_owner')
                ->response();
        }

        if ($user->isOfficeAdmin()) {
            return (new PolicyGuard)
                ->denyIf(! $this->belongsToOffice($user, $ticket), 'office_mismatch')
                ->response();
        }

        if ($this->isStaffRole($user)) {
            return (new PolicyGuard)
                ->denyIf(! $this->isAssignedStaff($user, $ticket) && ! $this->isClaimedBy($user, $ticket), 'not_assigned_staff')
                ->response();
        }

        return (new PolicyGuard)->denyIf(true, 'insufficient_role')->response();
    }
}
