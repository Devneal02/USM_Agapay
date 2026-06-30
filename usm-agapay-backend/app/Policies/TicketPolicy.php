<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Ticket\Models\Ticket;

class TicketPolicy
{
    /**
     * Determine whether the user can view any tickets.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the ticket.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        // Clients can view their own tickets; staff/admins can view all.
        if ($user->isClient()) {
            return $ticket->client_id === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can create a ticket.
     */
    public function create(User $user): bool
    {
        // Any authenticated user can create a ticket (clients primarily).
        return true;
    }

    /**
     * Determine whether the user can update the ticket.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->isServiceStaff()
            || $user->isOfficeAdmin()
            || $user->isSystemAdmin();
    }

    /**
     * Determine whether the user can delete the ticket.
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->isSystemAdmin();
    }
}