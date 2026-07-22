<?php

namespace App\Domain\Office\Models;

use App\Domain\Auth\Models\User;
use App\Domain\Flag\Models\FlagStatus;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Office extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'active',
        'performance_score',
        'flag_count',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'performance_score' => 'integer',
            'flag_count' => 'integer',
        ];
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'office_staff',
            'office_id',
            'user_id',
        )->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(OfficeSchedule::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function flagStatus(): MorphMany
    {
        return $this->morphMany(FlagStatus::class, 'flaggable');
    }
}
