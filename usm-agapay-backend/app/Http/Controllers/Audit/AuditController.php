<?php

namespace App\Http\Controllers\Audit;

use App\Domain\Audit\Models\AuditLog;
use App\Http\Controllers\Controller;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    use QueryFilterTrait;
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'actor_id' => ['nullable', 'integer', 'min:1'],
            'action' => ['nullable', 'string', 'max:100'],
            'entity_type' => ['nullable', 'string', 'max:50'],
            'entity_id' => ['nullable', 'string', 'max:26'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AuditLog::query()
            ->with(['actor' => fn ($q) => $q->withTrashed()])
            ->latest('created_at');

        if ($request->filled('actor_id')) {
            $query->where('actor_id', $request->integer('actor_id'));
        }

        if ($request->filled('action')) {
            $query->where('action', (string) $request->string('action'));
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', (string) $request->string('entity_type'));
        }

        if ($request->filled('entity_id')) {
            $query->where('entity_id', (string) $request->string('entity_id'));
        }

        if ($request->filled('from_date')) {
            $query->where('created_at', '>=', (string) $request->date('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->where('created_at', '<=', (string) $request->date('to_date'));
        }

        $paginator = $query->paginate(
            min(max((int) $request->integer('per_page', 15), 1), 100)
        )->withQueryString();

        $paginator->setCollection($paginator->getCollection()->map(fn (AuditLog $log) => $this->payload($log))->values());

        return $this->paginatedResponse($paginator);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json([
            'data' => $this->payload(AuditLog::query()->with(['actor' => fn ($q) => $q->withTrashed()])->findOrFail($id)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'action' => $log->action,
            'module' => $log->module,
            'description' => $log->description,
            'entity_type' => $log->entity_type,
            'entity_id' => $log->entity_id,
            'payload' => $log->payload,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'created_at' => $log->created_at?->toISOString(),
            'actor' => $log->relationLoaded('actor') && $log->actor ? [
                'id' => $log->actor->id,
                'name' => $log->actor->name,
                'email' => $log->actor->email,
                'role' => $log->actor->role,
            ] : null,
        ];
    }
}
