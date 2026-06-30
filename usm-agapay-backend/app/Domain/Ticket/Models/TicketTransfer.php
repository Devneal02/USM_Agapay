<?php

namespace App\Domain\Ticket\Models;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketTransfer extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'ticket_id',
        'origin_service_id',
        'origin_office_id',
        'destination_service_id',
        'destination_office_id',
        'transfer_reason',
        'transferred_by',
        'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'origin_service_id' => 'integer',
            'origin_office_id' => 'integer',
            'destination_service_id' => 'integer',
            'destination_office_id' => 'integer',
            'transferred_by' => 'integer',
            'transferred_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function originService(): BelongsTo

    {
        return $this->belongsTo(Service::class, 'origin_service_id');
    }

    public function destinationService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'destination_service_id');
    }

    public function originOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'origin_office_id');
    }

    public function destinationOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'destination_office_id');
    }

    public function fromOffice(): BelongsTo
    {
        return $this->originOffice();
    }

    public function toOffice(): BelongsTo
    {
        return $this->destinationOffice();
    }

    public function transferredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }
}
