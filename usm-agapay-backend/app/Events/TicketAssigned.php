<?php

namespace App\Events;

use App\Domain\Ticket\Models\Ticket;
use App\Events\Concerns\SerializesTicketPayload;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketAssigned implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels, SerializesTicketPayload;

    public function __construct(
        public Ticket $ticket,
        public int $userId,
    ) {}

    public function broadcastAs(): string
    {
        return 'TicketAssigned';
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("users.{$this->userId}");
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'ticket' => $this->ticketPayload($this->ticket),
        ];
    }
}
