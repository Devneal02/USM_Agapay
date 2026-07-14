<?php

namespace App\Http\Controllers\ARTA;

use App\Domain\ARTA\Models\ARTAMetric;
use App\Domain\Ticket\Models\Ticket;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ARTA Compliance Controller
 *
 * Handles ARTA (Anti-Red Tape Authority) compliance tracking
 * for citizen charter service delivery timelines.
 */
class ARTAController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = (int) $request->integer('per_page', 15);

        $metrics = ARTAMetric::query()
            ->with('ticket.service', 'ticket.office', 'ticket.client')
            ->when(! $user->hasRole('system_admin'), function ($query) use ($user) {
                $officeIds = $user->offices()->pluck('offices.id');
                $query->whereHas('ticket', fn ($q) => $q->whereIn('current_office_id', $officeIds));
            })
            ->orderBy('start_date', 'desc')
            ->paginate($perPage);

        return response()->json($metrics);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'ticket_id' => ['required', 'string', 'exists:tickets,id'],
        ]);

        $ticket = Ticket::query()->with('service')->findOrFail($request->ticket_id);

        if ($ticket->artaMetric) {
            return response()->json(['message' => 'ARTA metric already exists for this ticket.'], 409);
        }

        $artaCalculator = app(\App\Domain\ARTA\Services\ARTADateCalculator::class);
        $startDate = now();

        $dates = $artaCalculator->calculate($ticket->office_id, $startDate, $ticket->service->arta_classification);

        $metric = ARTAMetric::create([
            'ticket_id' => $ticket->id,
            'start_date' => $startDate,
            'due_date' => $dates->due_date,
            'remaining_time' => $artaCalculator->getRemainingWorkingHours($ticket->office_id, $startDate, $dates->due_date),
            'breached' => false,
        ]);

        return response()->json($metric, 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        $query = ARTAMetric::query()
            ->with('ticket.service', 'ticket.office', 'ticket.client')
            ->whereKey($id)
            ->orWhere('ticket_id', $id);

        if (! $user->hasRole('system_admin')) {
            $officeIds = $user->offices()->pluck('offices.id');
            $query->whereHas('ticket', fn ($q) => $q->whereIn('current_office_id', $officeIds));
        }

        $metric = $query->firstOrFail();

        return response()->json($metric);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'remaining_time' => ['sometimes', 'numeric', 'min:0'],
            'breached' => ['sometimes', 'boolean'],
            'warning_sent_at' => ['sometimes', 'nullable', 'date'],
            'breach_sent_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $user = $request->user();
        $metric = ARTAMetric::query()
            ->whereKey($id)
            ->when(! $user->hasRole('system_admin'), function ($query) use ($user) {
                $officeIds = $user->offices()->pluck('offices.id');
                $query->whereHas('ticket', fn ($q) => $q->whereIn('current_office_id', $officeIds));
            })
            ->firstOrFail();

        $metric->update($request->only(['remaining_time', 'breached', 'warning_sent_at', 'breach_sent_at']));

        return response()->json($metric);
    }

    public function trend(Request $request): JsonResponse
    {
        $user = $request->user();
        $months = (int) $request->integer('months', 12);

        $query = ARTAMetric::query()
            ->select(
                DB::raw("FORMAT(start_date, 'yyyy-MM') as month"),
                DB::raw('count(*) as total'),
                DB::raw('sum(case when breached = 1 then 1 else 0 end) as breached'),
                DB::raw('sum(case when warned_at is not null and breached = 0 then 1 else 0 end) as warning')
            )
            ->where('start_date', '>=', now()->subMonths($months)->startOfMonth())
            ->when(! $user->hasRole('system_admin'), function ($query) use ($user) {
                $officeIds = $user->offices()->pluck('offices.id');
                $query->whereHas('ticket', fn ($q) => $q->whereIn('current_office_id', $officeIds));
            })
            ->groupBy(DB::raw("FORMAT(start_date, 'yyyy-MM')"))
            ->orderBy('month')
            ->get();

        return response()->json(['data' => $query]);
    }
}
