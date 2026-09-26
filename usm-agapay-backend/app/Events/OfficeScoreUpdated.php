<?php

namespace App\Events;

use App\Domain\Office\Models\OfficeStat;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OfficeScoreUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly OfficeStat $stat
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('office.'.$this->stat->office_id),
        ];
    }

    public function broadcastWith(): array
    {
        // Existing sockets can outlive authorization. Never broadcast protected data;
        // clients must re-fetch it through the authenticated, scoped API.
        return ['refresh' => true];
    }
}
