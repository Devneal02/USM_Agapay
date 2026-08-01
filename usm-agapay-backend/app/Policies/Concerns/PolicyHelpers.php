<?php

namespace App\Policies\Concerns;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Ticket\Models\Ticket;

/**
 * Shared contextual rules for policies.
 *
 * Keeps repetitive context checks (office membership, assignment,
 * ownership, ticket status) in one place so policies stay small and
 * compose these helpers with PolicyGuard.
 */
trait PolicyHelpers
{
    protected const TERMINAL_TICKET_STATUSES = [
        'closed',
        'cancelled_by_client',
        'cancelled_by_office',
    ];

    protected const NON_TRANSFERABLE_TICKET_STATUSES = [
        'resolved',
        'waiting_for_evaluation',
        'closed',
        'cancelled_by_client',
        'cancelled_by_office',
    ];

    protected const STAFF_ROLES = ['service_staff', 'office_admin', 'system_admin'];

    protected function isStaffRole(User $user): bool
    {
        return in_array($user->role, self::STAFF_ROLES, true);
    }

    protected function isTicketOwner(User $user, Ticket $ticket): bool
    {
        return (int) $ticket->client_id === (int) $user->id;
    }

    protected function belongsToOffice(User $user, Ticket $ticket): bool
    {
        return $user->offices()->whereKey($ticket->current_office_id)->exists();
    }

    protected function managesOffice(User $user, Office|int|string $office): bool
    {
        return $user->canManageOffice($office);
    }

    protected function isAssignedStaff(User $user, Ticket $ticket): bool
    {
        return $ticket->assignment !== null
            && (int) $ticket->assignment->staff_id === (int) $user->id;
    }

    protected function isClaimedBy(User $user, Ticket $ticket): bool
    {
        return $ticket->claim !== null
            && (int) $ticket->claim->claimed_by === (int) $user->id;
    }

    protected function ticketHasStatus(Ticket $ticket, array $statuses): bool
    {
        return in_array($ticket->status, $statuses, true);
    }

    protected function isTerminalStatus(Ticket $ticket): bool
    {
        return $this->ticketHasStatus($ticket, self::TERMINAL_TICKET_STATUSES);
    }
}
