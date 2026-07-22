<?php

namespace App\Domain\Audit\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Audit\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogger
{
    public function log(
        string $action,
        string $module,
        string $entityType,
        string $entityId,
        ?string $description = null,
        ?array $payload = [],
        ?User $actor = null,
        ?Request $request = null,
    ): ?AuditLog {
        $actor ??= auth()->user();
        $request ??= request();

        try {
            return AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $actor?->id,
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'payload' => $payload,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}
