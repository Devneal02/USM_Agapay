<?php

namespace App\Domain\Audit\Observers;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditModelObserver
{
    public function created(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        app(AuditLogger::class)->log(
            actor: auth()->user(),
            action: $this->actionName($model, 'created'),
            entityType: class_basename($model),
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    public function updated(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        $changes = $model->getChanges();
        if (empty($changes)) {
            return;
        }

        $originals = $model->getOriginal();
        $before = [];
        $after = [];
        foreach ($changes as $key => $newValue) {
            $before[$key] = array_key_exists($key, $originals) ? $originals[$key] : null;
            $after[$key] = $newValue;
        }

        app(AuditLogger::class)->log(
            actor: auth()->user(),
            action: $this->actionName($model, 'updated'),
            entityType: class_basename($model),
            entityId: (string) $model->getKey(),
            payload: ['before' => $before, 'after' => $after],
        );
    }

    public function deleted(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        app(AuditLogger::class)->log(
            actor: auth()->user(),
            action: $this->actionName($model, 'deleted'),
            entityType: class_basename($model),
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    public function restored(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        app(AuditLogger::class)->log(
            actor: auth()->user(),
            action: $this->actionName($model, 'restored'),
            entityType: class_basename($model),
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    public function forceDeleted(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        app(AuditLogger::class)->log(
            actor: auth()->user(),
            action: $this->actionName($model, 'force_deleted'),
            entityType: class_basename($model),
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    private function actionName(Model $model, string $event): string
    {
        return Str::snake(class_basename($model)) . '.' . $event;
    }
}
