<?php

namespace App\Domain\Auth\Models;

use App\Domain\Auth\Services\PermissionDependencyService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

class PermissionDependency extends Model
{
    protected $fillable = [
        'permission_id',
        'depends_on_id',
        'type',
        'group_key',
    ];

    protected $casts = [
        'type' => 'string',
        'group_key' => 'string',
    ];

    protected static function booted(): void
    {
        static::saving(function (PermissionDependency $dep): void {
            // Prevent self-dependency — a permission can never require itself.
            if ($dep->permission_id === $dep->depends_on_id) {
                throw ValidationException::withMessages([
                    'depends_on_id' => 'A permission cannot depend on itself.',
                ]);
            }

            // Prevent circular dependencies by running a DFS cycle check
            // before the edge is persisted.
            $service = app(PermissionDependencyService::class);

            if ($service->wouldCreateCycle($dep->permission_id, $dep->depends_on_id)) {
                throw ValidationException::withMessages([
                    'depends_on_id' => 'Adding this dependency would create a circular dependency.',
                ]);
            }
        });
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'permission_id');
    }

    public function dependsOn(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'depends_on_id');
    }
}
