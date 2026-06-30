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
        'start_date',
        'due_date',
        'remaining_time',
        'breached',
        'warned_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date' => 'date',
            'remaining_time' => 'integer',
            'breached' => 'boolean',
            'warned_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
