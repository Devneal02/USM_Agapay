<?php

namespace App\Http\Controllers\User;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\IndexUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserController extends Controller
{
    use QueryFilterTrait;

    public function __construct()
    {
        $this->authorizeResource(User::class, 'user');
    }

    public function index(IndexUserRequest $request): JsonResponse
    {
        $query = User::query()
            ->with('offices')
            ->orderBy('name');

        $filters = $request->validated();

        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['office_id'])) {
            $query->whereHas('offices', fn (Builder $query) => $query->whereKey($filters['office_id']));
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            // Escape LIKE wildcards to prevent pattern injection
            $search = addcslashes($search, '%_\\');

            $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate((int) $request->integer('per_page', 15))->withQueryString();

        return $this->paginatedResponse($paginator, UserResource::class);
    }

    public function show(User $user): JsonResponse
    {
        return (new UserResource($user->load('offices')))->response();
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        if ($request->user()->is($user) && $request->has('status') && $request->validated('status') !== 'active') {
            throw new ConflictHttpException('You cannot restrict your own account.');
        }

        $data = $request->validated();

        return DB::transaction(function () use ($request, $user, $data): JsonResponse {
            $before = $user->only(['name', 'role', 'status']);

            $user->update(collect($data)
                ->only(['name', 'role', 'status'])
                ->all());

            if (array_key_exists('role', $data)) {
                if (Role::where('name', $data['role'])->exists()) {
                    $user->syncRoles([$data['role']]);
                }
            }

            if (array_key_exists('office_ids', $data)) {
                $role = $data['role'] ?? $user->role;

                $roleModel = Role::where('name', $role)->first();

                if ($roleModel && ! $roleModel->hasPermissionTo('tickets.open') && $data['office_ids'] !== []) {
                    throw new AuthorizationException('Only roles that handle tickets can be assigned to offices.');
                }

                $officeIds = $data['office_ids'];

                if ($role === 'office_admin' && count($officeIds) > 1) {
                    $officeIds = array_slice($officeIds, 0, 1);
                }

                $user->offices()->sync($officeIds);
            } elseif ($request->has('role')) {
                $roleModel = Role::where('name', $request->input('role'))->first();
                if ($roleModel && ! $roleModel->hasPermissionTo('tickets.open')) {
                    $user->offices()->sync([]);
                }
            }

            AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $request->user()->id,
                'action' => 'user.updated',
                'module' => 'User Management',
                'description' => "Updated user profile: {$user->name}",
                'entity_type' => 'User',
                'entity_id' => (string) $user->id,
                'payload' => [
                    'before' => $before,
                    'after' => $user->refresh()->only(['name', 'role', 'status']),
                    'office_ids' => $user->offices()->pluck('offices.id')->all(),
                ],
                'created_at' => now(),
            ]);

            return (new UserResource($user->load('offices')))->response();
        });
    }
}
