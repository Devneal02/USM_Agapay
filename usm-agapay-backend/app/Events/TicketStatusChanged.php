<?php

namespace App\Events;

use App\Domain\Ticket\Models\Ticket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketStatusChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public string $status,
    ) {}

    public function broadcastAs(): string
    {
        return 'TicketStatusChanged';
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("tickets.{$this->ticket->id}");
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        // Existing sockets can outlive authorization. Never broadcast protected data;
        // clients must re-fetch it through the authenticated, scoped API.
        return ['refresh' => true];
    }
}
