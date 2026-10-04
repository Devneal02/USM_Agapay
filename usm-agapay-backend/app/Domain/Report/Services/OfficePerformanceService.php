<?php

namespace App\Domain\Report\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Flag\Models\FlagStatus;
use App\Domain\Office\Models\Office;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAssignment;
use App\Domain\Ticket\Models\TicketTransfer;
use App\Domain\Evaluation\Models\TicketEvaluation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OfficePerformanceService
{
    public function metricsForOffice(int $officeId, array $filters = []): array
    {
        $office = Office::findOrFail($officeId);

        $tickets = Ticket::where('current_office_id', $officeId)
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)))
            ->get();

        $staff = $office->staff()->where('users.role', 'service_staff')->get();
        $activeStaff = $staff->filter(fn($u) => $u->isActive());

        $total = $tickets->count();
        $submitted = $tickets->where('status', 'submitted')->count();
        $assigned = $tickets->whereIn('status', ['open', 'in_progress'])->count();
        $inProgress = $tickets->where('status', 'in_progress')->count();
        $resolved = $tickets->whereIn('status', ['resolved', 'closed'])->count();
        $closed = $tickets->where('status', 'closed')->count();
        $cancelled = $tickets->whereIn('status', ['cancelled_by_client', 'cancelled_by_office'])->count();
        $overdue = $tickets->filter(fn($t) => $t->artaMetric && $t->artaMetric->breached)->count();

        $avgResTime = $this->avgResolutionTime($tickets);
        $avgRespTime = $this->avgResponseTime($tickets, $officeId);
        $satisfaction = $this->satisfactionForOffice($tickets);

        $staffAnalytics = $this->staffAnalytics($staff, $officeId, $filters);
        $staffRankings = $this->rankStaff($staffAnalytics);

        // Use the same filtered cohort as the totals; separate queries previously
        // ignored status/category filters and produced contradictory charts.
        $monthlyVolume = $tickets->groupBy(fn ($ticket) => $ticket->created_at->format('Y-m'))
            ->sortKeys()->map(fn ($group, $month) => ['month' => $month, 'total' => $group->count()])->values()->all();
        $categories = $tickets->groupBy(fn ($ticket) => $ticket->service?->name ?? 'Unknown')
            ->map(fn ($group, $category) => ['category' => $category, 'count' => $group->count()])->values()->all();
        $trends = $tickets->groupBy(fn ($ticket) => $ticket->created_at->format('Y-m-d'))->sortKeys()
            ->map(fn ($group, $date) => ['date' => $date, 'count' => $group->count()])->values()->all();
        $peakHours = $tickets->groupBy(fn ($ticket) => $ticket->created_at->format('H:00'))->sortKeys()
            ->map(fn ($group, $hour) => ['hour' => $hour, 'count' => $group->count()])->values()->all();
        $resolutionTrends = $tickets->filter(fn ($ticket) => $ticket->resolved_at)
            ->groupBy(fn ($ticket) => $ticket->resolved_at->format('Y-m'))->sortKeys()
            ->map(fn ($group, $month) => ['month' => $month, 'count' => $group->count()])->values()->all();
        $aging = $this->ticketAging($tickets);
        $workload = $this->officeWorkload($tickets);
        $staffWorkloadDist = $this->staffWorkloadDistribution($staff, $officeId);
        $escalations = $this->escalations($officeId, $filters);
        $reassignments = $this->reassignments($officeId, $filters);

        $flag = FlagStatus::where('flaggable_type', Office::class)
            ->where('flaggable_id', $officeId)
            ->first();

        return [
            'total_tickets' => $total,
            'submitted_tickets' => $submitted,
            'assigned_tickets' => $assigned,
            'in_progress_tickets' => $inProgress,
            'resolved_tickets' => $resolved,
            'closed_tickets' => $closed,
            'cancelled_tickets' => $cancelled,
            'overdue_tickets' => $overdue,
            'average_resolution_time_hours' => $avgResTime,
            'average_response_time_hours' => $avgRespTime,
            'satisfaction_rating' => $satisfaction,
            'total_staff' => $staff->count(),
            'active_staff' => $activeStaff->count(),
            'staff_analytics' => $staffAnalytics,
            'staff_rankings' => $staffRankings,
            'monthly_ticket_volume' => $monthlyVolume,
            'ticket_categories' => $categories,
            'ticket_trends' => $trends,
            'peak_hours' => $peakHours,
            'resolution_trends' => $resolutionTrends,
            'ticket_aging' => $aging,
            'office_workload' => $workload,
            'status_distribution' => $tickets->groupBy('status')
                ->map(fn ($group, $status) => ['status' => $status, 'count' => $group->count()])->values()->all(),
            'staff_workload_distribution' => $staffWorkloadDist,
            'ticket_escalations' => $escalations,
            'ticket_reassignments' => $reassignments,
            'cancellation_flag' => $flag ? [
                'cancellation_rate' => (float) $flag->cancellation_rate,
                'is_flagged' => $flag->is_flagged,
                'window_days' => $flag->window_days,
                'calculated_at' => $flag->calculated_at?->toIso8601String(),
            ] : null,
        ];
    }

    private function avgResolutionTime($tickets): float
    {
        $resolved = $tickets->filter(fn($t) => $t->resolved_at);
        if ($resolved->isEmpty()) return 0;
        $total = $resolved->sum(fn($t) => $t->created_at->diffInHours($t->resolved_at));
        return round($total / $resolved->count(), 2);
    }

    private function avgResponseTime($tickets, int $officeId): float
    {
        $times = [];
        foreach ($tickets as $ticket) {
            if ($ticket->assignment && $ticket->assignment->assigned_at) {
                $created = $ticket->created_at;
                $assigned = $ticket->assignment->assigned_at;
                if ($assigned && $created) {
                    $times[] = $created->diffInHours($assigned);
                }
            }
        }
        return count($times) > 0 ? round(array_sum($times) / count($times), 2) : 0;
    }

    private function satisfactionForOffice($tickets): float
    {
        $ticketIds = $tickets->pluck('id')->toArray();
        $evaluations = TicketEvaluation::whereIn('ticket_id', $ticketIds)
            ->with('responses')->get();
        $total = 0; $count = 0;
        foreach ($evaluations as $e) {
            foreach ($e->responses as $r) {
                if (is_numeric($r->answer_value)) { $total += (float) $r->answer_value; $count++; }
            }
        }
        return $count > 0 ? round($total / $count, 2) : 0;
    }

    private function staffAnalytics($staff, int $officeId, array $filters): array
    {
        return $staff->map(function ($user) use ($officeId, $filters) {
            $ticketIds = TicketAssignment::where('staff_id', $user->id)->pluck('ticket_id');
            $tickets = Ticket::whereIn('id', $ticketIds)
                ->where('current_office_id', $officeId)
                ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $v))
                ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
                ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
                ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)))
                ->get();

            $assigned = $tickets->count();
            $completed = $tickets->whereIn('status', ['resolved', 'closed'])->count();
            $submitted = $tickets->where('status', 'submitted')->count();
            $overdue = $tickets->filter(fn($t) => $t->artaMetric && $t->artaMetric->breached)->count();

            $times = [];
            foreach ($tickets as $t) {
                if ($t->resolved_at) { $times[] = $t->created_at->diffInHours($t->resolved_at); }
            }
            $avgResTime = count($times) > 0 ? round(array_sum($times) / count($times), 2) : 0;

            $respTimes = [];
            foreach ($tickets as $t) {
                if ($t->assignment && $t->assignment->assigned_at) {
                    $respTimes[] = $t->created_at->diffInHours($t->assignment->assigned_at);
                }
            }
            $avgRespTime = count($respTimes) > 0 ? round(array_sum($respTimes) / count($respTimes), 2) : 0;

            $completionRate = $assigned > 0 ? round(($completed / $assigned) * 100, 2) : 0;

            $sat = $this->calculateStaffSatisfaction($ticketIds->toArray());

            return [
                'staff_id' => $user->id,
                'staff_name' => $user->name,
                'tickets_assigned' => $assigned,
                'tickets_completed' => $completed,
                'submitted' => $submitted,
                'overdue' => $overdue,
                'average_resolution_time_hours' => $avgResTime,
                'average_response_time_hours' => $avgRespTime,
                'completion_rate' => $completionRate,
                'satisfaction_rating' => $sat,
            ];
        })->toArray();
    }

    private function calculateStaffSatisfaction(array $ticketIds): float
    {
        $evals = TicketEvaluation::whereIn('ticket_id', $ticketIds)->with('responses')->get();
        $total = 0; $count = 0;
        foreach ($evals as $e) {
            foreach ($e->responses as $r) {
                if (is_numeric($r->answer_value)) { $total += (float) $r->answer_value; $count++; }
            }
        }
        return $count > 0 ? round($total / $count, 2) : 0;
    }

    private function rankStaff(array $analytics): array
    {
        $byProductivity = collect($analytics)->sortByDesc('completion_rate')->values()->toArray();
        $bySpeed = collect($analytics)->sortBy('average_resolution_time_hours')->values()->toArray();
        $byCompleted = collect($analytics)->sortByDesc('tickets_completed')->values()->toArray();
        $bySatisfaction = collect($analytics)->sortByDesc('satisfaction_rating')->values()->toArray();
        $byResponse = collect($analytics)->sortBy('average_response_time_hours')->values()->toArray();

        return [
            'by_productivity' => $byProductivity,
            'by_resolution_speed' => $bySpeed,
            'by_tickets_completed' => $byCompleted,
            'by_satisfaction' => $bySatisfaction,
            'by_response_time' => $byResponse,
        ];
    }

    private function monthlyVolume(int $officeId, array $filters): array
    {
        $monthExpr = "CONVERT(VARCHAR(7), created_at, 120)";
        $rows = Ticket::where('current_office_id', $officeId)
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)))
            ->select(DB::raw("$monthExpr as month"), DB::raw('count(*) as total'))
            ->groupBy(DB::raw($monthExpr))->orderBy(DB::raw($monthExpr))->get();
        return $rows->map(fn($r) => ['month' => $r->month, 'total' => (int) $r->total])->toArray();
    }

    private function categoryBreakdown(int $officeId, array $filters): array
    {
        $rows = Ticket::where('current_office_id', $officeId)
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->join('services', 'tickets.service_id', '=', 'services.id')
            ->select('services.name', DB::raw('count(*) as total'))
            ->groupBy('services.name')->orderByDesc('total')->get();
        return $rows->map(fn($r) => ['category' => $r->name, 'count' => (int) $r->total])->toArray();
    }

    private function ticketTrends(int $officeId, array $filters): array
    {
        $dateExpr = "CONVERT(VARCHAR(10), created_at, 120)";
        $rows = Ticket::where('current_office_id', $officeId)
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)))
            ->select(DB::raw("$dateExpr as date"), DB::raw('count(*) as total'))
            ->groupBy(DB::raw($dateExpr))->orderBy(DB::raw($dateExpr))->get();
        return $rows->map(fn($r) => ['date' => $r->date, 'count' => (int) $r->total])->toArray();
    }

    private function peakHours(int $officeId, array $filters): array
    {
        $hourExpr = "DATEPART(HOUR, created_at)";
        $rows = Ticket::where('current_office_id', $officeId)
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)))
            ->select(DB::raw("$hourExpr as hour"), DB::raw('count(*) as total'))
            ->groupBy(DB::raw($hourExpr))->orderBy(DB::raw($hourExpr))->get();
        return $rows->map(fn($r) => ['hour' => $r->hour . ':00', 'count' => (int) $r->total])->toArray();
    }

    private function resolutionTrends(int $officeId, array $filters): array
    {
        $monthExpr = "CONVERT(VARCHAR(7), resolved_at, 120)";
        $rows = Ticket::where('current_office_id', $officeId)
            ->whereNotNull('resolved_at')
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)))
            ->select(DB::raw("$monthExpr as month"), DB::raw('count(*) as total'))
            ->groupBy(DB::raw($monthExpr))->orderBy(DB::raw($monthExpr))->get();
        return $rows->map(fn($r) => ['month' => $r->month, 'count' => (int) $r->total])->toArray();
    }

    private function ticketAging($tickets): array
    {
        $now = now();
        $ageGroups = [
            'under_24h' => 0, '1_3_days' => 0, '4_7_days' => 0,
            '1_2_weeks' => 0, '2_4_weeks' => 0, 'over_month' => 0,
        ];
        foreach ($tickets as $ticket) {
            if (in_array($ticket->status, ['resolved', 'closed', 'cancelled_by_client', 'cancelled_by_office'])) continue;
            $hours = $ticket->created_at->diffInHours($now);
            match (true) {
                $hours < 24 => $ageGroups['under_24h']++,
                $hours < 72 => $ageGroups['1_3_days']++,
                $hours < 168 => $ageGroups['4_7_days']++,
                $hours < 336 => $ageGroups['1_2_weeks']++,
                $hours < 672 => $ageGroups['2_4_weeks']++,
                default => $ageGroups['over_month']++,
            };
        }
        return $ageGroups;
    }

    private function officeWorkload($tickets): array
    {
        $active = $tickets->whereIn('status', ['open', 'in_progress'])->count();
        $resolved = $tickets->whereIn('status', ['resolved', 'closed'])->count();
        $submitted = $tickets->whereIn('status', ['submitted'])->count();
        $cancelled = $tickets->whereIn('status', ['cancelled_by_client', 'cancelled_by_office'])->count();
        return [
            ['type' => 'active', 'count' => $active],
            ['type' => 'resolved', 'count' => $resolved],
            ['type' => 'submitted', 'count' => $submitted],
            ['type' => 'cancelled', 'count' => $cancelled],
        ];
    }

    private function staffWorkloadDistribution($staff, int $officeId): array
    {
        return $staff->map(function ($user) use ($officeId) {
            $count = Ticket::where('current_office_id', $officeId)
                ->whereHas('assignment', fn($q) => $q->where('staff_id', $user->id))
                ->whereIn('status', ['open', 'in_progress'])
                ->count();
            return ['staff_name' => $user->name, 'active_tickets' => $count];
        })->toArray();
    }

    private function escalations(int $officeId, array $filters): array
    {
        $query = Ticket::where('current_office_id', $officeId)
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)));
        return [
            'total_escalations' => (clone $query)->where('transfer_count', '>', 0)->count(),
            'current_escalated' => (clone $query)->where('status', 'transferred')->count(),
        ];
    }

    private function reassignments(int $officeId, array $filters): array
    {
        $base = TicketTransfer::where(function ($query) use ($officeId) {
            $query->where('origin_office_id', $officeId)
                ->orWhere('destination_office_id', $officeId);
        });
        if (isset($filters['date_from'])) {
            $base->where('transferred_at', '>=', $filters['date_from']);
        }
        if (isset($filters['date_to'])) {
            $base->where('transferred_at', '<', Carbon::parse($filters['date_to'])->addDay());
        }
        return ['total_reassignments' => $base->count()];
    }
}
