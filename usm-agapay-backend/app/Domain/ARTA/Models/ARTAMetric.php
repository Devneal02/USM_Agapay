<?php

namespace App\Domain\ARTA\Models;

use App\Domain\Ticket\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ARTAMetric extends Model
{
    public $timestamps = false;

    protected $table = 'arta_metrics';

    protected $fillable = [
        'ticket_id',
        'arta_classification',
        'start_date',
        'due_date',
        'remaining_time',
        'breached',
        'warned_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'due_date' => 'datetime',
            'remaining_time' => 'decimal:1',
            'breached' => 'boolean',
            'warned_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
