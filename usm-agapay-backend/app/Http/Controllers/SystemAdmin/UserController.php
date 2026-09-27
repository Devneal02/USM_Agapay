<?php

namespace App\Http\Controllers\SystemAdmin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\PrivilegeGuard;
use App\Domain\Auth\Services\RoleSyncService;
use App\Domain\Auth\Services\UserPermissionService;
use App\Domain\Notification\Models\Notification;
use App\Events\NotificationSent;
use App\Http\Controllers\Controller;
use App\Http\Middleware\PreserveSystemAdmin;
use App\Http\Requests\SystemAdmin\BulkUpdateUserRoleRequest;
use App\Http\Requests\SystemAdmin\GrantPermissionRequest;
use App\Http\Requests\SystemAdmin\RevokePermissionRequest;
use App\Http\Requests\SystemAdmin\StoreUserRequest;
use App\Http\Requests\SystemAdmin\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * System-admin user management endpoints (V6 §4.2, §18).
 *
 * GET    /api/admin/users              — paginated, filterable list of users
 * GET    /api/admin/users/{id}         — show one user
 * PATCH  /api/admin/users/{id}/status  — change account status, writes audit log
 * PUT    /api/admin/users/{id}/role    — change user role, writes audit log
 * POST   /api/admin/users/{id}/permissions      — grant a direct permission
 * DELETE /api/admin/users/{id}/permissions/{slug} — revoke a direct permission
 * POST   /api/admin/users/bulk-role             — bulk role assignment
 */
class UserController extends Controller
{
    use QueryFilterTrait;

    public function __construct(
        private readonly RoleSyncService $roleSyncService,
        private readonly UserPermissionService $permissionService,
    ) {
        $this->middleware(PreserveSystemAdmin::class);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'role' => ['nullable', 'string', 'exists:roles,name'],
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

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        abort_unless($request->user()->can('roles.assign_role'), 403);
        app(PrivilegeGuard::class)->role($request->user(), $data['role']);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
            'role' => $data['role'],
            'status' => 'active',
            'phone' => $data['phone'] ?? null,
            'college_program' => $data['college_program'] ?? null,
        ]);

        $role = Role::where('name', $data['role'])->first();
        if ($role) {
            $user->assignRole($role);
        }

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $request->user()->id,
            'action' => 'user.created',
            'module' => 'User Management',
            'description' => "Created user: {$user->name}",
            'entity_type' => 'User',
            'entity_id' => (string) $user->id,
            'payload' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        $notification = Notification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'type' => 'user.welcome',
            'data' => [
                'action' => 'user_welcome',
                'title' => 'Welcome to Agapay!',
                'message' => "Hello {$user->name}, welcome to USM Agapay!",
            ],
        ]);

        event(new NotificationSent($notification));

        return (new UserResource($user->load('offices')))->response();
    }

    public function destroy(User $user, Request $request): JsonResponse
    {
        app(PrivilegeGuard::class)->user($request->user(), $user);
        if ($request->user()->is($user)) {
            throw new ConflictHttpException('You cannot delete your own account.');
        }

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $request->user()->id,
            'action' => 'user.deleted',
            'module' => 'User Management',
            'description' => "Deleted user: {$user->name}",
            'entity_type' => 'User',
            'entity_id' => (string) $user->id,
            'payload' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        $user->tokens()->delete();
        PersonalAccessToken::where('name', 'impersonation:'.$user->id)->delete();
        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        app(PrivilegeGuard::class)->user($request->user(), $user);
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

        if ($previousStatus === $newStatus) {
            return (new UserResource($user->load('offices')))->response();
        }

        $user->status = $newStatus;
        $user->save();

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $request->user()->id,
            'action' => 'user.status_changed',
            'module' => 'User Management',
            'description' => "Changed {$user->name}'s status from {$previousStatus} to {$newStatus}",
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

    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        app(PrivilegeGuard::class)->user($request->user(), $user);
        $newRoleSlug = (string) $request->validated('role');
        app(PrivilegeGuard::class)->role($request->user(), $newRoleSlug);

        if ($request->user()->is($user) && $newRoleSlug !== 'system_admin') {
            throw new ConflictHttpException('You cannot demote your own account.');
        }

        $previousRole = $user->role;

        if ($previousRole === $newRoleSlug) {
            return (new UserResource($user->load('offices')))->response();
        }

        $user = $this->roleSyncService->syncRole($user, $newRoleSlug);

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $request->user()->id,
            'action' => 'user.role_changed',
            'module' => 'User Management',
            'description' => "Changed {$user->name}'s role from {$previousRole} to {$newRoleSlug}",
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

    public function grantPermission(GrantPermissionRequest $request, User $user): JsonResponse
    {
        $permissionSlug = (string) $request->validated('permission');

        $user = $this->permissionService->grantPermission($user, $permissionSlug, $request);

        return (new UserResource($user->load('offices')))->response();
    }

    public function revokePermission(RevokePermissionRequest $request, User $user): JsonResponse
    {
        $permissionSlug = (string) $request->validated('permission');

        $user = $this->permissionService->revokePermission($user, $permissionSlug, $request);

        return (new UserResource($user->load('offices')))->response();
    }

    public function bulkUpdateRole(BulkUpdateUserRoleRequest $request): JsonResponse
    {
        $userIds = $request->validated('user_ids');
        $roleSlug = (string) $request->validated('role');
        $actor = $request->user();
        $affected = [];
        $guard = app(PrivilegeGuard::class);
        $guard->role($actor, $roleSlug);
        foreach (User::whereIn('id', $userIds)->get() as $target) {
            $guard->user($actor, $target);
        }

        foreach ($userIds as $userId) {
            $user = User::find($userId);
            if (! $user) {
                continue;
            }

            if ($actor->is($user) && $roleSlug !== 'system_admin') {
                continue;
            }

            $previousRole = $user->role;
            if ($previousRole === $roleSlug) {
                continue;
            }

            $user = $this->roleSyncService->syncRole($user, $roleSlug);

            AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $actor->id,
                'action' => 'user.role_changed',
                'module' => 'User Management',
                'description' => "Changed {$user->name}'s role from {$previousRole} to {$roleSlug}",
                'entity_type' => 'User',
                'entity_id' => (string) $user->id,
                'payload' => [
                    'from' => $previousRole,
                    'to' => $roleSlug,
                    'bulk' => true,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            $affected[] = $user->id;
        }

        return response()->json([
            'message' => __('Roles updated successfully.'),
            'data' => [
                'affected_count' => count($affected),
                'affected_user_ids' => $affected,
            ],
        ]);
    }
}
