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

/**
 * @property string $id
 * @property int $client_id
 * @property int $office_id
 * @property int $service_id
 * @property int $origin_office_id
 * @property int $current_office_id
 * @property string $title
 * @property string $description
 * @property string $status
 * @property int $transfer_count
 * @property \Illuminate\Support\Carbon|null $resolved_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 * @property string|null $cancellation_reason
 * @property int|null $cancelled_by_user_id
 * @property bool $cancelled_at_client_request
 * @property string|null $resolution_note
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Domain\Auth\Models\User $client
 * @property-read \App\Domain\Service\Models\Service $service
 * @property-read \App\Domain\Office\Models\Office $office
 * @property-read \App\Domain\Office\Models\Office $originOffice
 * @property-read \App\Domain\Office\Models\Office $currentOffice
 */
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
        'cancelled_by_user_id',
        'cancelled_at_client_request',
        'resolution_note',
    ];

    protected function casts(): array
    {
        return [
            'transfer_count' => 'integer',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'cancelled_at_client_request' => 'boolean',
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

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }
}
