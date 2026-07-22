<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\Services\AuthorizationService;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthorizationController extends Controller
{
    public function __construct(
        private readonly AuthorizationService $authService,
    ) {}

    /**
     * POST /api/authorize
     *
     * Check if the authenticated user can perform an action on a resource.
     *
     * Request body:
     *   - permission: string (required) — the permission slug to check
     *   - resource_type: string (optional) — e.g., 'ticket', 'office', 'service', 'evaluation_template'
     *   - resource_id: string|int (optional) — the resource ID
     *
     * Response:
     *   - allowed: bool
     *   - reason: string|null
     *   - context: array
     */
    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'permission' => ['required', 'string', 'exists:permissions,name'],
            'resource_type' => ['nullable', 'string', 'in:ticket,office,service,evaluation_template'],
            'resource_id' => ['required_with:resource_type', 'string'],
        ]);

        $user = $request->user();
        $permission = $validated['permission'];
        $resourceType = $validated['resource_type'] ?? null;
        $resourceId = $validated['resource_id'] ?? null;

        $resource = $this->resolveResource($resourceType, $resourceId);

        $result = $this->authService->can($user, $permission, $resource);

        return $result->toResponse();
    }

    /**
     * POST /api/authorize/batch
     *
     * Check multiple permissions at once for a resource.
     *
     * Request body:
     *   - permissions: string[] (required) — permission slugs to check
     *   - resource_type: string (optional) — e.g., 'ticket', 'office', 'service', 'evaluation_template'
     *   - resource_id: string|int (optional) — the resource ID
     */
    public function authorizeBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'exists:permissions,name'],
            'resource_type' => ['nullable', 'string', 'in:ticket,office,service,evaluation_template'],
            'resource_id' => ['required_with:resource_type', 'string'],
        ]);

        $user = $request->user();
        $permissions = $validated['permissions'];
        $resourceType = $validated['resource_type'] ?? null;
        $resourceId = $validated['resource_id'] ?? null;

        $resource = $this->resolveResource($resourceType, $resourceId);

        $results = $this->authService->canAny($user, $permissions, $resource);

        $response = [];
        foreach ($results as $permission => $result) {
            $response[$permission] = $result->toArray();
        }

        return response()->json($response);
    }

    private function resolveResource(?string $type, ?string $id): ?\Illuminate\Database\Eloquent\Model
    {
        if (! $type || ! $id) {
            return null;
        }

        return match ($type) {
            'ticket' => Ticket::find($id),
            'office' => Office::find($id),
            'service' => Service::find($id),
            'evaluation_template' => EvaluationTemplate::find($id),
            default => null,
        };
    }
}
