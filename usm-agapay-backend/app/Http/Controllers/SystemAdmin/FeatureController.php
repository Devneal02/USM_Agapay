<?php

namespace App\Http\Controllers\SystemAdmin;

use App\Domain\Feature\Models\Feature;
use App\Domain\Feature\Services\FeatureService;
use App\Http\Controllers\Controller;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FeatureController
 *
 * System-admin Feature Management: list the feature catalog, change a
 * feature's status (active / disabled / maintenance), and view the
 * per-feature status history.
 */
class FeatureController extends Controller
{
    use QueryFilterTrait;

    public function __construct(
        private readonly FeatureService $featureService,
    ) {}

    public function index(): JsonResponse
    {
        $catalog = $this->featureService->catalog();

        $data = $catalog->map(function (Feature $feature): array {
            $latest = $feature->latestHistory->first();

            return [
                'id' => $feature->id,
                'key' => $feature->key,
                'name' => $feature->name,
                'description' => $feature->description,
                'group' => $feature->group,
                'module' => $feature->module,
                'status' => $feature->status,
                'maintenance_message' => $feature->maintenance_message,
                'permissions' => $feature->permissions ?? [],
                'order' => $feature->order,
                'updated_at' => $feature->updated_at?->toISOString(),
                'latest_history' => $latest ? [
                    'status' => $latest->status,
                    'note' => $latest->note,
                    'actor' => $latest->actor ? [
                        'id' => $latest->actor->id,
                        'name' => $latest->actor->name,
                    ] : null,
                    'created_at' => $latest->created_at?->toISOString(),
                ] : null,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function updateStatus(Request $request, Feature $feature): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', Feature::STATUSES)],
            'note' => ['nullable', 'string', 'max:2000'],
            'maintenance_message' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->featureService->setStatus(
            feature: $feature,
            status: $validated['status'],
            note: $validated['note'] ?? null,
            maintenanceMessage: $validated['maintenance_message'] ?? null,
        );

        $feature->refresh();

        return response()->json([
            'message' => 'Feature status updated.',
            'data' => [
                'id' => $feature->id,
                'key' => $feature->key,
                'name' => $feature->name,
                'status' => $feature->status,
                'maintenance_message' => $feature->maintenance_message,
            ],
        ]);
    }

    public function history(Request $request, Feature $feature): JsonResponse
    {
        $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $paginator = $feature->history()
            ->with('actor:id,name,email')
            ->latest('id')
            ->paginate(max((int) $request->integer('per_page', 20), 1))
            ->withPath($request->url())
            ->appends($request->query());

        $paginator->getCollection()->transform(function ($entry): array {
            return [
                'id' => $entry->id,
                'status' => $entry->status,
                'note' => $entry->note,
                'actor' => $entry->actor ? [
                    'id' => $entry->actor->id,
                    'name' => $entry->actor->name,
                ] : null,
                'created_at' => $entry->created_at?->toISOString(),
            ];
        });

        return $this->paginatedResponse($paginator);
    }
}