<?php

namespace App\Http\Controllers\Office;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Http\Controllers\Controller;
use App\Http\Requests\Office\StoreOfficeStaffRequest;
use App\Http\Resources\UserResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfficeStaffController extends Controller
{
    public function index(Office $office): JsonResponse
    {
        $this->authorize('manageStaff', $office);

        return response()->json([
            'data' => UserResource::collection($office->staff()
                ->where('role', 'service_staff')
                ->with('offices')
                ->orderBy('name')
                ->get())->resolve(request()),
        ]);
    }

    /**
     * Search the service-staff directory for users that can be assigned to
     * this office. Returns active service_staff users that aren't already
     * on the office's roster, matching the optional `q` filter.
     */
    public function search(Request $request, Office $office): JsonResponse
    {
        $this->authorize('manageStaff', $office);

        $query = User::query()
            ->where('role', 'service_staff')
            ->where('status', 'active')
            ->whereDoesntHave('offices', fn (Builder $builder) => $builder->whereKey($office->id))
            ->with('offices')
            ->orderBy('name');

        if ($request->filled('q')) {
            $search = addcslashes(trim((string) $request->input('q')), '%_\\');
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        $results = $query->limit(20)->get();

        return response()->json([
            'data' => UserResource::collection($results)->resolve($request),
        ]);
    }

    public function store(StoreOfficeStaffRequest $request, Office $office): JsonResponse
    {
        $this->authorize('manageStaff', $office);
        $staff = User::query()->where('role', 'service_staff')->findOrFail($request->validated('user_id'));

        return DB::transaction(function () use ($request, $office, $staff): JsonResponse {
            $office->staff()->syncWithoutDetaching([$staff->id]);

            AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $request->user()->id,
                'action' => 'office.staff_added',
                'entity_type' => 'Office',
                'entity_id' => (string) $office->id,
                'payload' => [
                    'staff_user_id' => $staff->id,
                ],
                'created_at' => now(),
            ]);

            return (new UserResource($staff->load('offices')))
                ->response()
                ->setStatusCode(201);
        });
    }

    public function destroy(Office $office, User $user): Response
    {
        $actor = request()->user();
        $this->authorize('manageStaff', $office);

        DB::transaction(function () use ($actor, $office, $user): void {
            $office->staff()->detach($user->id);

            AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => $actor->id,
                'action' => 'office.staff_removed',
                'entity_type' => 'Office',
                'entity_id' => (string) $office->id,
                'payload' => [
                    'staff_user_id' => $user->id,
                ],
                'created_at' => now(),
            ]);
        });

        return response()->noContent();
    }
}
