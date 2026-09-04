<?php

namespace App\Domain\Feature\Models;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'feature_status_history';

    protected $fillable = [
        'feature_id',
        'status',
        'note',
        'actor_id',
    ];

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}