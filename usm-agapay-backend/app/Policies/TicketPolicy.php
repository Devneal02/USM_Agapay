<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Ticket\Models\Ticket;

/**
 * Ticket policy — registered via Gate::policy() but NOT used by
 * TicketController. Ticket routes use {ticket} as a string UUID
 * (not implicit model binding), so authorizeResource() cannot
 * resolve this policy. Row-level visibility and mutation gating
 * are handled by TicketService::visibleTicketsQuery() and
 * ensureCanProcessTicket() respectively.
 *
 * This policy is retained for:
 * 1. Gate::allows() checks elsewhere (e.g. Blade views).
 * 2. Test coverage of the authorization intent.
 */
class TicketPolicy
{
    /**
     * Determine whether the user can view any tickets.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('tickets.view');
    }

    /**
     * Determine whether the user can view the ticket.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->hasPermissionTo('tickets.view')) {
            if ($user->isClient()) {
                return $ticket->client_id === $user->id;
            }
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('tickets.create');
    }

    /**
     * Determine whether the user can update the ticket.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        // Clients should not be able to update tickets directly
        // (they can only comment/cancel).  Staff and admins need
        // the specific tickets.open permission, not just tickets.view.
        return $user->hasPermissionTo('tickets.open') && ! $user->isClient();
    }
}