<?php

namespace App\Http\Controllers\ARTA;

use App\Domain\ARTA\Models\ARTAMetric;
use App\Domain\Ticket\Models\Ticket;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            ->with('ticket.service', 'ticket.office')
            ->when($user->isServiceStaff() || $user->isOfficeAdmin(), function ($query) use ($user) {
                $officeIds = $user->offices()->pluck('offices.id');
                $query->whereHas('ticket', fn ($q) => $q->whereIn('current_office_id', $officeIds));
            })
            ->latest()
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
        $startDate = now()->startOfDay();
        $targetDays = $artaCalculator->targetWorkingDays($ticket->service->arta_classification);

        $metric = ARTAMetric::create([
            'ticket_id' => $ticket->id,
            'start_date' => $startDate->toDateString(),
            'due_date' => $artaCalculator->calculate($ticket->office_id, $startDate, $ticket->service->arta_classification)->due_date->toDateString(),
            'remaining_time' => $targetDays,
            'breached' => false,
        ]);

        return response()->json($metric, 201);
    }

    public function show(string $id): JsonResponse
    {
        $metric = ARTAMetric::query()
            ->with('ticket.service', 'ticket.office')
            ->whereKey($id)
            ->orWhere('ticket_id', $id)
            ->firstOrFail();

        return response()->json($metric);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'remaining_time' => ['sometimes', 'integer', 'min:0'],
            'breached' => ['sometimes', 'boolean'],
            'warning_sent_at' => ['sometimes', 'nullable', 'date'],
            'breach_sent_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $metric = ARTAMetric::query()->findOrFail($id);
        $metric->update($request->only(['remaining_time', 'breached', 'warning_sent_at', 'breach_sent_at']));

        return response()->json($metric);
    }
}
