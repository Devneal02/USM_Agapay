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

class TicketStatusChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels, SerializesTicketPayload;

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
        return [
            'ticket' => $this->ticketPayload($this->ticket),
            'status' => $this->status,
        ];
    }
}
