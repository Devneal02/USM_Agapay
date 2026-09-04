<?php

namespace App\Domain\Feature\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feature extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DISABLED = 'disabled';
    public const STATUS_MAINTENANCE = 'maintenance';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_DISABLED,
        self::STATUS_MAINTENANCE,
    ];

    protected $fillable = [
        'key',
        'name',
        'description',
        'group',
        'module',
        'permissions',
        'status',
        'maintenance_message',
        'order',
    ];

    protected $casts = [
        'permissions' => 'array',
        'order' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    public function history(): HasMany
    {
        return $this->hasMany(FeatureStatusHistory::class);
    }

    public function latestHistory(): HasMany
    {
        return $this->history()->latest('id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isDisabled(): bool
    {
        return $this->status === self::STATUS_DISABLED;
    }

    public function isUnderMaintenance(): bool
    {
        return $this->status === self::STATUS_MAINTENANCE;
    }
}