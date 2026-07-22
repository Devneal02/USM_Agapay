<?php

namespace App\Events;

use App\Domain\Auth\Models\User;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public User $actor,
        public bool $atClientRequest,
    ) {}
}
