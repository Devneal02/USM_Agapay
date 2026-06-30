<?php

namespace App\Http\Controllers\SystemAdmin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * System-admin user management endpoints (V6 §4.2, §18).
 *
 * GET    /api/admin/users              — paginated, filterable list of users
 * GET    /api/admin/users/{id}         — show one user
 * PATCH  /api/admin/users/{id}/status  — change account status, writes audit log
 *
 * Distinct from UserController (which lives at /api/users and handles
 * general CRUD including role/office assignment). This controller is
 * focused on administrative oversight and status governance, and is
 * restricted to system_admin role.
 */
class UserController extends Controller
{
    use QueryFilterTrait;

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'role' => ['nullable', 'in:client,service_staff,office_admin,system_admin'],
            'status' => ['nullable', 'in:active,warning,suspended,disabled'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query()
            ->with('offices')
            ->orderBy('name');

        if ($request->filled('role')) {
            $query->where('role', (string) $request->string('role'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = addcslashes(trim((string) $request->string('search')), '%_\\');
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate(
            min(max((int) $request->integer('per_page', 15), 1), 100)
        )->withQueryString();

        return $this->paginatedResponse($paginator, UserResource::class);
    }

    public function show(User $user): JsonResponse
    {
        return (new UserResource($user->load('offices')))->response();
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,warning,suspended,disabled'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = (string) $data['status'];
        $reason = isset($data['reason']) ? (string) $data['reason'] : null;

        if ($request->user()->is($user) && $newStatus !== 'active') {
            throw new ConflictHttpException('You cannot restrict your own account.');
        }

        $previousStatus = $user->status;

        // No-op when status didn't change
        if ($previousStatus === $newStatus) {
            return (new UserResource($user->load('offices')))->response();
        }

        $user->status = $newStatus;
        $user->save();

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $request->user()->id,
            'action' => 'user.status_changed',
            'entity_type' => 'User',
            'entity_id' => (string) $user->id,
            'payload' => [
                'from' => $previousStatus,
                'to' => $newStatus,
                'reason' => $reason,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return (new UserResource($user->load('offices')))->response();
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', 'exists:roles,slug'],
        ]);

        $newRoleSlug = (string) $data['role'];

        if ($request->user()->is($user) && $newRoleSlug !== 'system_admin') {
            throw new ConflictHttpException('You cannot demote your own account.');
        }

        $previousRole = $user->role;

        // Sync to roles table (for RBAC)
        $roleRecord = \App\Domain\Auth\Models\Role::where('slug', $newRoleSlug)->first();
        if ($roleRecord) {
            $user->roles()->sync([$roleRecord->id]);
        }

        if ($previousRole === $newRoleSlug) {
            return (new UserResource($user->load('offices')))->response();
        }

        // Update raw string column
        $user->role = $newRoleSlug;
        $user->save();

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $request->user()->id,
            'action' => 'user.role_changed',
            'entity_type' => 'User',
            'entity_id' => (string) $user->id,
            'payload' => [
                'from' => $previousRole,
                'to' => $newRoleSlug,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return (new UserResource($user->load('offices')))->response();
    }
}
