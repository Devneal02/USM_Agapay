<?php

namespace App\Domain\Audit\Observers;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditModelObserver
{
    private const MODULE_MAP = [
        'User' => 'User Management',
        'Office' => 'Office Management',
        'OfficeStaff' => 'Office Management',
        'OfficeSchedule' => 'Office Management',
        'OfficeStat' => 'Office Management',
        'OfficeFlag' => 'Office Management',
        'Service' => 'Services',
        'Faq' => 'FAQ Management',
        'EvaluationTemplate' => 'Evaluations',
        'TicketEvaluation' => 'Evaluations',
        'EvaluationQuestion' => 'Evaluations',
        'EvaluationResponse' => 'Evaluations',
        'ARTAMetric' => 'ARTA Compliance',
        'TicketComment' => 'Tickets',
        'TicketClaim' => 'Tickets',
        'TicketAttachment' => 'Tickets',
        'TicketAssignment' => 'Tickets',
        'TicketActivity' => 'Tickets',
        'TicketTransfer' => 'Tickets',
    ];

    private function tryLog(string $action, string $module, string $description, string $entityType, string $entityId, array $payload): void
    {
        try {
            app(AuditLogger::class)->log(
                actor: auth()->user(),
                action: $action,
                module: $module,
                description: $description,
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

        $entityType = class_basename($model);

        $this->tryLog(
            action: $this->actionName($model, 'created'),
            module: self::MODULE_MAP[$entityType] ?? 'System',
            description: "Created {$this->entityLabel($model)}",
            entityType: $entityType,
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    public function updated(Model $model): void
    {
        if ($model instanceof AuditLog || $model instanceof Ticket) {
            return;
        }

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

        $entityType = class_basename($model);

        $this->tryLog(
            action: $this->actionName($model, 'updated'),
            module: self::MODULE_MAP[$entityType] ?? 'System',
            description: "Updated {$this->entityLabel($model)}",
            entityType: $entityType,
            entityId: (string) $model->getKey(),
            payload: ['before' => $before, 'after' => $after],
        );
    }

    public function deleted(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        $entityType = class_basename($model);

        $this->tryLog(
            action: $this->actionName($model, 'deleted'),
            module: self::MODULE_MAP[$entityType] ?? 'System',
            description: "Deleted {$this->entityLabel($model)}",
            entityType: $entityType,
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    public function restored(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        $entityType = class_basename($model);

        $this->tryLog(
            action: $this->actionName($model, 'restored'),
            module: self::MODULE_MAP[$entityType] ?? 'System',
            description: "Restored {$this->entityLabel($model)}",
            entityType: $entityType,
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    public function forceDeleted(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        $entityType = class_basename($model);

        $this->tryLog(
            action: $this->actionName($model, 'force_deleted'),
            module: self::MODULE_MAP[$entityType] ?? 'System',
            description: "Permanently deleted {$this->entityLabel($model)}",
            entityType: $entityType,
            entityId: (string) $model->getKey(),
            payload: ['attributes' => $model->getAttributes()],
        );
    }

    private function entityLabel(Model $model): string
    {
        $name = $model->name ?? $model->title ?? $model->email ?? $model->getKey();
        $label = class_basename($model);

        return "{$label} ({$name})";
    }

    private function actionName(Model $model, string $event): string
    {
        return Str::snake(class_basename($model)) . '.' . $event;
    }
}
