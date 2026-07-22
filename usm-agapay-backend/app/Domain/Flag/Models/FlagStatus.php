<?php

namespace App\Domain\Flag\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FlagStatus extends Model
{
    protected $fillable = [
        'flaggable_type',
        'flaggable_id',
        'cancellation_rate',
        'is_flagged',
        'window_days',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'cancellation_rate' => 'decimal:2',
            'is_flagged' => 'boolean',
            'window_days' => 'integer',
            'calculated_at' => 'datetime',
        ];
    }

    public function flaggable(): MorphTo
    {
        return $this->morphTo();
    }
}
