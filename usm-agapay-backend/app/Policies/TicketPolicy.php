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

    /**
     * Determine whether the user can create a ticket.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('tickets.view');
    }

    /**
     * Determine whether the user can update the ticket.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        // Service staff, office admins, and system admins can update tickets
        // The middleware ensures they only hit their office's tickets.
        // Clients should not be able to update tickets directly (they can only comment/cancel).
        return $user->hasPermissionTo('tickets.view') && ! $user->isClient();
    }

    /**
     * Determine whether the user can delete the ticket.
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        // Only system admins should delete, which is granted via Gate::before.
        // Returning false here means only users with Gate::before bypass can delete.
        return false; 
    }
}