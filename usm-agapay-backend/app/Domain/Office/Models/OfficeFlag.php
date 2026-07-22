<?php

namespace App\Domain\Office\Models;

use App\Domain\Auth\Models\User;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeFlag extends Model
{
    protected $fillable = [
        'office_id',
        'ticket_id',
        'cancelled_by',
        'reason',
        'cancelled_at_client_request',
    ];

    protected function casts(): array
    {
        return [
            'cancelled_at_client_request' => 'boolean',
        ];
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
