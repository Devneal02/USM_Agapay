<?php

namespace App\Http\Controllers\Report;

use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Office\Models\Office;
use App\Domain\Ticket\Models\Ticket;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function ticketSummary(Request $request): JsonResponse
    {
        $query = $this->scopedTickets($request);
        $byStatus = (clone $query)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $total = $byStatus->sum();
        $open = $byStatus->only([
            'open',
            'in_progress',
        ])->sum();
        $resolved = $byStatus->get('resolved', 0);
        $closed = $byStatus->get('closed', 0);
        $cancelled = $byStatus->only(['cancelled_by_client', 'cancelled_by_office'])->sum();

        return response()->json([
            'data' => [
                'total' => $total,
                'open' => $open,
                'resolved' => $resolved,
                'closed' => $closed,
                'cancelled' => $cancelled,
                'by_status' => $byStatus,
            ],
        ]);
    }

    public function artaCompliance(Request $request): JsonResponse
    {
        $query = $this->scopedTickets($request)->whereHas('artaMetric');
        
        $metrics = (clone $query)
            ->join('arta_metrics', 'tickets.id', '=', 'arta_metrics.ticket_id')
            ->select(
                DB::raw('count(*) as total'),
                DB::raw('sum(case when arta_metrics.breached = 1 then 1 else 0 end) as breached'),
                DB::raw('sum(case when arta_metrics.warned_at is not null and arta_metrics.breached = 0 then 1 else 0 end) as warning')
            )
            ->first();

        $total = (int) ($metrics->total ?? 0);
        $breached = (int) ($metrics->breached ?? 0);
        $warning = (int) ($metrics->warning ?? 0);

        return response()->json([
            'data' => [
                'total_tracked' => $total,
                'on_track' => max($total - $breached - $warning, 0),
                'warning' => $warning,
                'breached' => $breached,
                'compliance_rate' => $total === 0 ? 100.0 : round((($total - $breached) / $total) * 100, 2),
            ],
        ]);
    }

    public function officePerformance(Request $request): JsonResponse
    {
        $officeIds = $this->visibleOfficeIds($request);
        $openTicketCounts = Ticket::query()
            ->when($officeIds !== null, fn (Builder $query) => $query->whereIn('current_office_id', $officeIds))
            ->whereIn('status', [
                'open',
                'in_progress',
            ])
            ->select('current_office_id', DB::raw('count(*) as total'))
            ->groupBy('current_office_id')
            ->pluck('total', 'current_office_id');

        $offices = Office::query()
            ->when($officeIds !== null, fn (Builder $query) => $query->whereIn('id', $officeIds))
            ->withCount(['services', 'staff'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $offices->map(fn (Office $office) => [
                'id' => $office->id,
                'name' => $office->name,
                'code' => $office->code,
                'active' => $office->active,
                'services_count' => $office->services_count,
                'staff_count' => $office->staff_count,
                'open_tickets_count' => (int) ($openTicketCounts[$office->id] ?? 0),
                'flag_count' => $office->flag_count,
                'performance_score' => $office->performance_score,
            ])->values(),
        ]);
    }

    public function evaluationSummary(Request $request): JsonResponse
    {
        $ticketIds = $this->scopedTickets($request)->pluck('id');
        $evaluations = TicketEvaluation::query()
            ->with('responses')
            ->whereIn('ticket_id', $ticketIds)
            ->get();

        $totalSatisfaction = 0;
        $satisfactionCount = 0;

        foreach ($evaluations as $evaluation) {
            foreach ($evaluation->responses as $response) {
                if (is_numeric($response->answer_value)) {
                    $totalSatisfaction += (float) $response->answer_value;
                    $satisfactionCount++;
                }
            }
        }

        $averageSatisfaction = $satisfactionCount > 0 ? round($totalSatisfaction / $satisfactionCount, 2) : 0.0;

        return response()->json([
            'data' => [
                'total' => $evaluations->count(),
                'completion_rate' => $ticketIds->isEmpty() ? 0.0 : round(($evaluations->count() / $ticketIds->count()) * 100, 2),
                'average_satisfaction' => $averageSatisfaction,
            ],
        ]);
    }

    private function scopedTickets(Request $request): Builder
    {
        $query = Ticket::query();
        $user = $request->user();

        if ($user->hasRole('system_admin')) {
            // Can see all tickets
        } elseif ($user->hasAnyPermission(['tickets.transfer', 'tickets.open', 'tickets.resolve'])) {
            $officeIds = $this->visibleOfficeIds($request);
            if ($officeIds !== null) {
                $query->where(function ($q) use ($user, $officeIds) {
                    $q->where('client_id', $user->id)
                      ->orWhereIn('current_office_id', $officeIds);
                });
            }
        } else {
            $query->where(function ($q) use ($user) {
                $q->where('client_id', $user->id)
                  ->orWhereHas('assignment', function ($q2) use ($user) {
                      $q2->where('staff_id', $user->id);
                  });
            });
        }

        if ($request->filled('office_id')) {
            $query->where('current_office_id', $request->integer('office_id'));
        }

        if ($request->filled('service_id')) {
            $query->where('service_id', $request->integer('service_id'));
        }

        if ($request->filled('assignee_id')) {
            $query->whereHas('assignment', function ($q) use ($request) {
                $q->where('staff_id', $request->input('assignee_id'));
            });
        }

        return $query;
    }

    /**
     * @return array<int, int>|null
     */
    private function visibleOfficeIds(Request $request): ?array
    {
        $user = $request->user();

        if ($user->hasRole('system_admin')) {
            return null;
        }

        return $user->offices()
            ->pluck('offices.id')
            ->map(fn (mixed $id) => (int) $id)
            ->all();
    }

    public function adminSummary(Request $request): JsonResponse
    {
        $activeUsers = \App\Domain\User\Models\User::whereHas('tokens', function ($query) {
            $query->where('last_used_at', '>=', now()->subMinutes(15));
        })->count();

        $totalUsers = \App\Domain\User\Models\User::count();
        $pendingTickets = \App\Domain\Ticket\Models\Ticket::where('status', 'open')->count();
        $activeOffices = \App\Domain\Office\Models\Office::where('is_active', true)->count();

        return response()->json([
            'data' => [
                'active_users' => $activeUsers,
                'total_users' => $totalUsers,
                'pending_tickets' => $pendingTickets,
                'active_offices' => $activeOffices,
            ],
        ]);
    }
}
