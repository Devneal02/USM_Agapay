<?php

namespace App\Domain\Evaluation\Models;

use App\Domain\Office\Models\Office;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationTemplate extends Model
{
    protected $fillable = [
        'office_id',
        'name',
        'description',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(EvaluationQuestion::class, 'template_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(\App\Domain\Service\Models\Service::class, 'evaluation_template_id');
    }
}
