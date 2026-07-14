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