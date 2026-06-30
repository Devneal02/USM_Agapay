<?php

namespace App\Domain\Ticket\Models;

use App\Domain\ARTA\Models\ARTAMetric;
use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'client_id',
        'office_id',
        'service_id',
        'origin_office_id',
        'current_office_id',
        'title',
        'description',
        'status',
        'transfer_count',
        'resolved_at',
        'closed_at',
        'cancellation_reason',
        'resolution_note',
    ];

    protected function casts(): array
    {
        return [
            'transfer_count' => 'integer',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function originOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'origin_office_id');
    }

    public function currentOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'current_office_id');
    }

    public function artaMetric(): HasOne
    {
        return $this->hasOne(ARTAMetric::class);
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class);
    }

    public function claim(): HasOne
    {
        return $this->hasOne(TicketClaim::class);
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(TicketEvaluation::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(TicketTransfer::class);
    }
}
