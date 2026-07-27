<?php

namespace App\Http\Controllers\Office;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Ticket\Models\Ticket;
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
    public function index(Request $request, Office $office): JsonResponse
    {
        $actor = $request->user();
        if (!$actor->hasRole('system_admin') && !$actor->offices()->whereKey($office->id)->exists()) {
            abort(403, 'You do not have access to this office.');
        }

        $query = $office->staff()
            ->where('role', 'service_staff')
            ->with('offices')
            ->orderBy('name');

        if ($request->input('context') === 'assign') {
            $query->withCount([
                'assignments as active_ticket_count' => function (Builder $q) {
                    $q->whereHas('ticket', fn (Builder $t) => $t->where('status', 'in_progress'));
                },
            ]);
        }

        $staff = $query->get();

        if ($request->input('context') === 'assign') {
            $staff->each(function ($user) {
                $user->has_active_ticket = ($user->active_ticket_count ?? 0) > 0;
                unset($user->active_ticket_count);
            });
        }

        return response()->json([
            'data' => UserResource::collection($staff)->resolve(request()),
        ]);
    }

    public function search(Request $request, Office $office): JsonResponse
    {
        $actor = $request->user();
        if (!$actor->hasRole('system_admin') && !$actor->offices()->whereKey($office->id)->exists()) {
            abort(403, 'You do not have access to this office.');
        }

        $query = User::query()
            ->where('role', 'service_staff')
            ->where('status', 'active')
            ->doesntHave('offices')
            ->with('offices')
            ->orderBy('name');

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'data' => UserResource::collection($query->limit(20)->get())->resolve(request()),
        ]);
    }

    public function store(StoreOfficeStaffRequest $request, Office $office): JsonResponse
    {
        $actor = $request->user();
        if (!$actor->hasRole('system_admin') && !$actor->offices()->whereKey($office->id)->exists()) {
            abort(403, 'You do not have access to this office.');
        }

        $user = User::findOrFail($request->validated('user_id'));

        $oldOffice = $user->offices()->first();
        if ($oldOffice) {
            $user->offices()->detach($oldOffice->id);
        }

        $user->offices()->attach($office->id);

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $request->user()->id,
            'action' => $oldOffice ? 'staff.reassigned' : 'staff.added',
            'module' => 'Office Management',
            'description' => $oldOffice
                ? "Reassigned {$user->name} from {$oldOffice->name} to {$office->name}"
                : "Added {$user->name} to {$office->name}",
            'entity_type' => 'Office',
            'entity_id' => (string) $office->id,
            'payload' => [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'old_office_id' => $oldOffice?->id,
                'old_office_name' => $oldOffice?->name,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'data' => UserResource::collection($office->staff()
                ->where('role', 'service_staff')
                ->with('offices')
                ->orderBy('name')
                ->get())->resolve(request()),
        ], 201);
    }

    public function destroy(Request $request, Office $office, User $user): Response
    {
        $actor = $request->user();
        if (!$actor->hasRole('system_admin') && !$actor->offices()->whereKey($office->id)->exists()) {
            abort(403, 'You do not have access to this office.');
        }

        $office->staff()->detach($user->id);

        AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $request->user()->id,
            'action' => 'staff.removed',
            'module' => 'Office Management',
            'description' => "Removed {$user->name} from {$office->name}",
            'entity_type' => 'Office',
            'entity_id' => (string) $office->id,
            'payload' => ['user_id' => $user->id, 'user_name' => $user->name],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->noContent();
    }
}
