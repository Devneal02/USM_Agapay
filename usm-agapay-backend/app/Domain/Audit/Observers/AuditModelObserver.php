<?php

namespace App\Domain\Audit\Observers;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditModelObserver
{
    private function tryLog(string $action, string $entityType, string $entityId, array $payload): void
    {
        try {
            app(AuditLogger::class)->log(
                actor: auth()->user(),
                action: $action,
                entityType: $entityType,
                entityId: $entityId,
                payload: $payload,
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function created(Model $model): void
    {
        if ($model instanceof AuditLog || $model instanceof Ticket) {
            return;
        }

        $this->tryLog(
            action: $this->actionName($model, 'created'),
            entityType: class_basename($model),
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    public function updated(Model $model): void
    {
        if ($model instanceof AuditLog || $model instanceof Ticket) {
            return;
        }

        // Skip system-triggered updates (no authenticated user) — these are
        // heartbeat timestamp touches from background processes, not human actions.
        if (! auth()->user()) {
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

        $this->tryLog(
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

        $this->tryLog(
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

        $this->tryLog(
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

        $this->tryLog(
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
