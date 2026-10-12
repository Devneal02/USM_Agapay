<?php

namespace App\Http\Controllers;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Ticket\Models\Ticket;
use App\Http\Resources\Office\OfficeScheduleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDetailsController extends Controller
{
    public function user(User $user): JsonResponse
    {
        $this->authorize('viewDetails', $user);
        $office = $user->offices()->first();
        return response()->json(['data' => [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'avatar_url' => $user->avatarUrl(), 'role' => $user->role,
            'role_label' => $user->roles()->first()?->display_name ?? $user->role,
            'status' => $user->status, 'email_verified' => $user->email_verified_at !== null,
            'created_at' => $user->created_at?->toISOString(),
            'office' => $office ? ['id' => $office->id, 'name' => $office->name, 'code' => $office->code] : null,
        ]]);
    }

    public function office(Request $request, Office $office): JsonResponse
    {
        $this->authorize('viewDetails', $office);
        $office->loadCount(['staff', 'services']);
        $counts = Ticket::where('current_office_id', $office->id)
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $completed = (int) $counts->get('resolved', 0) + (int) $counts->get('closed', 0);
        $cancelled = (int) $counts->get('cancelled_by_client', 0) + (int) $counts->get('cancelled_by_office', 0);
        $canViewSchedule = $request->user()->can('viewSchedule', $office);
        return response()->json(['data' => [
            'id' => $office->id, 'name' => $office->name, 'code' => $office->code,
            'description' => $office->description, 'active' => $office->active,
            'staff_count' => $office->staff_count, 'services_count' => $office->services_count,
            'tickets' => ['total' => (int) $counts->sum(), 'active' => (int) $counts->sum() - $completed - $cancelled,
                'completed' => $completed, 'cancelled' => $cancelled],
            'can_view_schedule' => $canViewSchedule,
            'schedules' => $canViewSchedule ? OfficeScheduleResource::collection($office->schedules()->orderBy('day_of_week')->get()) : null,
        ]]);
    }
}
