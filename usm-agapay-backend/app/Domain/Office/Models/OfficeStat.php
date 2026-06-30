<?php

namespace App\Domain\Office\Models;

use Illuminate\Database\Eloquent\Model;

class OfficeStat extends Model
{
    protected $fillable = [
        'office_id',
        'resolution_rate_percentage',
        'average_resolution_time_hours',
        'total_breaches',
        'last_calculated_at',
    ];

    protected $casts = [
        'resolution_rate_percentage' => 'float',
        'average_resolution_time_hours' => 'float',
        'total_breaches' => 'integer',
        'last_calculated_at' => 'datetime',
    ];

    public function office(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Domain\Office\Models\Office::class);
    }
}
