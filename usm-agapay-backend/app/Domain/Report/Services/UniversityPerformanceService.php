<?php

namespace App\Domain\Report\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Flag\Models\FlagStatus;
use App\Domain\Office\Models\Office;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAssignment;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Audit\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class UniversityPerformanceService
{
    public function universityMetrics(array $filters = []): array
    {
        $baseQuery = Ticket::query()
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['office_id'] ?? null, fn($q, $v) => $q->where('current_office_id', $v))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)));

        $allTickets = (clone $baseQuery)->get();
        $totalTickets = $allTickets->count();
        $activeTickets = $allTickets->whereIn('status', ['open', 'in_progress'])->count();
        $resolvedTickets = $allTickets->whereIn('status', ['resolved', 'closed'])->count();
        $cancelledTickets = $allTickets->whereIn('status', ['cancelled_by_client', 'cancelled_by_office'])->count();
        $closedTickets = $allTickets->where('status', 'closed')->count();

        $totalOffices = Office::count();
        $totalStaff = User::where('role', 'service_staff')->count();
        $totalOfficeAdmins = User::where('role', 'office_admin')->count();

        $avgResTime = $this->avgResolutionTime($allTickets);
        $avgRespTime = $this->avgResponseTime($baseQuery);
        $satisfaction = $this->overallSatisfaction($baseQuery);

        $officeComparisons = $this->officeComparisons($filters);
        $officeRankings = $this->rankOffices($officeComparisons);
        $staffRankings = $this->rankAllStaff($filters);

        $monthlyTrends = $this->monthlyTrends($baseQuery);
        $categories = $this->categoryBreakdown($baseQuery);
        $volumeByOffice = $this->volumeByOffice($filters);
        $statusDist = $this->statusDistribution($allTickets);
        $priorityDist = $this->priorityDistribution($baseQuery);
        $userActivity = $this->userActivity();
        $systemUsage = $this->systemUsage();
        $peakHours = $this->peakHours($baseQuery);
        $forecasting = $this->forecasting();
        $historicalTrends = $this->historicalTrends();

        return [
            'total_tickets' => $totalTickets,
            'active_tickets' => $activeTickets,
            'resolved_tickets' => $resolvedTickets,
            'cancelled_tickets' => $cancelledTickets,
            'closed_tickets' => $closedTickets,
            'total_offices' => $totalOffices,
            'total_staff' => $totalStaff,
            'total_office_admins' => $totalOfficeAdmins,
            'average_resolution_time_hours' => $avgResTime,
            'average_response_time_hours' => $avgRespTime,
            'overall_satisfaction_rating' => $satisfaction,
            'office_comparisons' => $officeComparisons,
            'office_rankings' => $officeRankings,
            'staff_rankings' => $staffRankings,
            'monthly_trends' => $monthlyTrends,
            'ticket_categories' => $categories,
            'ticket_volume_by_office' => $volumeByOffice,
            'status_distribution' => $statusDist,
            'priority_distribution' => $priorityDist,
            'user_activity' => $userActivity,
            'system_usage' => $systemUsage,
            'peak_hours' => $peakHours,
            'ticket_forecasting' => $forecasting,
            'historical_trends' => $historicalTrends,
        ];
    }

    private function avgResolutionTime($tickets): float
    {
        $resolved = $tickets->filter(fn($t) => $t->resolved_at);
        if ($resolved->isEmpty()) return 0;
        $total = $resolved->sum(fn($t) => $t->created_at->diffInHours($t->resolved_at));
        return round($total / $resolved->count(), 2);
    }

    private function avgResponseTime($baseQuery): float
    {
        $tickets = (clone $baseQuery)->whereHas('assignment')->with('assignment')->get();
        $times = [];
        foreach ($tickets as $ticket) {
            if ($ticket->assignment && $ticket->assignment->assigned_at) {
                $times[] = $ticket->created_at->diffInHours($ticket->assignment->assigned_at);
            }
        }
        return count($times) > 0 ? round(array_sum($times) / count($times), 2) : 0;
    }

    private function overallSatisfaction($baseQuery): float
    {
        $ticketIds = (clone $baseQuery)->pluck('id')->toArray();
        $evaluations = TicketEvaluation::whereIn('ticket_id', $ticketIds)->with('responses')->get();
        $total = 0; $count = 0;
        foreach ($evaluations as $e) {
            foreach ($e->responses as $r) {
                if (is_numeric($r->answer_value)) { $total += (float) $r->answer_value; $count++; }
            }
        }
        return $count > 0 ? round($total / $count, 2) : 0;
    }

    private function officeComparisons(array $filters): array
    {
        $offices = isset($filters['office_id'])
            ? Office::where('id', $filters['office_id'])->get()
            : Office::all();

        $officeIds = $offices->pluck('id')->toArray();
        $flagStatuses = FlagStatus::where('flaggable_type', Office::class)
            ->whereIn('flaggable_id', $officeIds)
            ->get()
            ->keyBy('flaggable_id');

        return $offices->map(function ($office) use ($filters, $flagStatuses) {
            $tickets = Ticket::where('current_office_id', $office->id)
                ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '>=', $v))
                ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '<', Carbon::parse($v)->addDay()))
                ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
                ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
                ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)))
                ->get();

            $total = $tickets->count();
            $completed = $tickets->whereIn('status', ['resolved', 'closed'])->count();
            $cancelled = $tickets->whereIn('status', ['cancelled_by_client', 'cancelled_by_office'])->count();
            $completionRate = $total > 0 ? round(($completed / $total) * 100, 2) : 0;

            $resTimes = [];
            foreach ($tickets as $t) {
                if ($t->resolved_at) $resTimes[] = $t->created_at->diffInHours($t->resolved_at);
            }
            $avgResTime = count($resTimes) > 0 ? round(array_sum($resTimes) / count($resTimes), 2) : 0;

            $respTimes = [];
            foreach ($tickets as $t) {
                if ($t->assignment && $t->assignment->assigned_at) {
                    $respTimes[] = $t->created_at->diffInHours($t->assignment->assigned_at);
                }
            }
            $avgRespTime = count($respTimes) > 0 ? round(array_sum($respTimes) / count($respTimes), 2) : 0;

            $pending = $tickets->whereIn('status', ['open'])->count();

            $flag = $flagStatuses->get($office->id);

            return [
                'office_id' => $office->id,
                'office_name' => $office->name,
                'office_code' => $office->code,
                'total_tickets' => $total,
                'resolved_tickets' => $completed,
                'cancelled_tickets' => $cancelled,
                'completion_rate' => $completionRate,
                'average_resolution_time_hours' => $avgResTime,
                'average_response_time_hours' => $avgRespTime,
                'pending_tickets' => $pending,
                'satisfaction_rating' => 0,
                'productivity_score' => $completionRate,
                'cancellation_flag' => $flag ? [
                    'cancellation_rate' => (float) $flag->cancellation_rate,
                    'is_flagged' => $flag->is_flagged,
                    'window_days' => $flag->window_days,
                    'calculated_at' => $flag->calculated_at?->toIso8601String(),
                ] : null,
            ];
        })->toArray();
    }

    private function rankOffices(array $comparisons): array
    {
        $coll = collect($comparisons);
        return [
            'by_productivity' => $coll->sortByDesc('productivity_score')->values()->toArray(),
            'by_resolution_speed' => $coll->sortBy('average_resolution_time_hours')->values()->toArray(),
            'by_satisfaction' => $coll->sortByDesc('satisfaction_rating')->values()->toArray(),
            'by_completed' => $coll->sortByDesc('completion_rate')->values()->toArray(),
            'by_lowest_pending' => $coll->sortBy('pending_tickets')->values()->toArray(),
            'by_processing_time' => $coll->sortBy('average_resolution_time_hours')->values()->toArray(),
        ];
    }

    private function rankAllStaff(array $filters): array
    {
        $staff = User::where('role', 'service_staff')->get();
        $staffIds = $staff->pluck('id')->toArray();
        $staffFlags = FlagStatus::where('flaggable_type', User::class)
            ->whereIn('flaggable_id', $staffIds)
            ->get()
            ->keyBy('flaggable_id');

        return $staff->map(function ($user) use ($filters, $staffFlags) {
            $ticketIds = TicketAssignment::where('staff_id', $user->id)->pluck('ticket_id');
            $tickets = Ticket::whereIn('id', $ticketIds)
                ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '>=', $v))
                ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '<', Carbon::parse($v)->addDay()))
                ->when($filters['office_id'] ?? null, fn($q, $v) => $q->where('current_office_id', $v))
                ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
                ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
                ->get();

            $completed = $tickets->whereIn('status', ['resolved', 'closed'])->count();
            $resTimes = [];
            foreach ($tickets as $t) {
                if ($t->resolved_at) $resTimes[] = $t->created_at->diffInHours($t->resolved_at);
            }
            $avgResTime = count($resTimes) > 0 ? round(array_sum($resTimes) / count($resTimes), 2) : 0;

            $respTimes = [];
            foreach ($tickets as $t) {
                if ($t->assignment && $t->assignment->assigned_at) {
                    $respTimes[] = $t->created_at->diffInHours($t->assignment->assigned_at);
                }
            }
            $avgRespTime = count($respTimes) > 0 ? round(array_sum($respTimes) / count($respTimes), 2) : 0;

            $sat = 0;
            $evals = TicketEvaluation::whereIn('ticket_id', $ticketIds)->with('responses')->get();
            $totalScore = 0; $count = 0;
            foreach ($evals as $e) {
                foreach ($e->responses as $r) {
                    if (is_numeric($r->answer_value)) { $totalScore += (float) $r->answer_value; $count++; }
                }
            }
            $sat = $count > 0 ? round($totalScore / $count, 2) : 0;

            $flag = $staffFlags->get($user->id);

            return [
                'staff_id' => $user->id,
                'staff_name' => $user->name,
                'office_name' => $user->offices->first()?->name ?? '—',
                'tickets_completed' => $completed,
                'average_resolution_time_hours' => $avgResTime,
                'average_response_time_hours' => $avgRespTime,
                'satisfaction_rating' => $sat,
                'productivity_score' => $tickets->count() > 0 ? round(($completed / $tickets->count()) * 100, 2) : 0,
                'cancellation_flag' => $flag ? [
                    'cancellation_rate' => (float) $flag->cancellation_rate,
                    'is_flagged' => $flag->is_flagged,
                ] : null,
            ];
        })->toArray();
    }

    private function monthlyTrends($baseQuery): array
    {
        $monthExpr = "CONVERT(VARCHAR(7), created_at, 120)";
        $rows = (clone $baseQuery)
            ->select(DB::raw("$monthExpr as month"),
                DB::raw('count(*) as created'),
                DB::raw("sum(case when resolved_at is not null then 1 else 0 end) as resolved"))
            ->groupBy(DB::raw($monthExpr))->orderBy(DB::raw($monthExpr))->get();
        return $rows->map(fn($r) => ['month' => $r->month, 'created' => (int) $r->created, 'resolved' => (int) $r->resolved])->toArray();
    }

    private function categoryBreakdown($baseQuery): array
    {
        $rows = (clone $baseQuery)
            ->join('services', 'tickets.service_id', '=', 'services.id')
            ->select('services.name', DB::raw('count(*) as total'))
            ->groupBy('services.name')->orderByDesc('total')->get();
        return $rows->map(fn($r) => ['category' => $r->name, 'count' => (int) $r->total])->toArray();
    }

    private function volumeByOffice(array $filters): array
    {
        return Office::all()->map(function ($office) use ($filters) {
            $count = Ticket::where('current_office_id', $office->id)
                ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '>=', $v))
                ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('tickets.created_at', '<', Carbon::parse($v)->addDay()))
                ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
                ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
                ->whereIn('status', ['open', 'in_progress', 'resolved', 'closed'])
                ->count();
            return ['office_name' => $office->name, 'count' => $count];
        })->toArray();
    }

    private function statusDistribution($tickets): array
    {
        return $tickets->groupBy('status')
            ->map(fn($g, $k) => ['status' => $k, 'count' => $g->count()])
            ->values()->toArray();
    }

    private function priorityDistribution($baseQuery): array
    {
        $rows = (clone $baseQuery)
            ->join('services', 'tickets.service_id', '=', 'services.id')
            ->select('services.priority_level', DB::raw('count(*) as total'))
            ->groupBy('services.priority_level')->get();
        return $rows->map(fn($r) => ['priority' => $r->priority_level, 'count' => (int) $r->total])->toArray();
    }

    private function userActivity(): array
    {
        $dateExpr = "CONVERT(VARCHAR(10), created_at, 120)";
        return User::select(DB::raw("$dateExpr as date"), DB::raw('count(*) as registrations'))
            ->groupBy(DB::raw($dateExpr))->orderBy(DB::raw($dateExpr))->get()
            ->map(fn($r) => ['date' => $r->date, 'registrations' => (int) $r->registrations])->toArray();
    }

    private function systemUsage(): array
    {
        $monthExpr = "CONVERT(VARCHAR(7), created_at, 120)";
        return AuditLog::select(DB::raw("$monthExpr as month"), DB::raw('count(*) as actions'))
            ->groupBy(DB::raw($monthExpr))->orderBy(DB::raw($monthExpr))->get()
            ->map(fn($r) => ['month' => $r->month, 'actions' => (int) $r->actions])->toArray();
    }

    private function peakHours($baseQuery): array
    {
        $hourExpr = "DATEPART(HOUR, created_at)";
        $rows = (clone $baseQuery)
            ->select(DB::raw("$hourExpr as hour"), DB::raw('count(*) as total'))
            ->groupBy(DB::raw($hourExpr))->orderBy(DB::raw($hourExpr))->get();
        return $rows->map(fn($r) => ['hour' => $r->hour . ':00', 'count' => (int) $r->total])->toArray();
    }

    private function forecasting(): array
    {
        $currentMonth = now()->startOfMonth();
        $monthExpr = "CONVERT(VARCHAR(7), created_at, 120)";
        $monthly = Ticket::select(DB::raw("$monthExpr as month"), DB::raw('count(*) as total'))
            ->where('created_at', '>=', $currentMonth->copy()->subMonths(6))
            ->groupBy(DB::raw($monthExpr))->orderBy(DB::raw($monthExpr))->get();

        $counts = $monthly->pluck('total')->toArray();
        $avg = count($counts) > 0 ? round(array_sum($counts) / count($counts)) : 0;

        $forecast = [];
        for ($i = 1; $i <= 3; $i++) {
            $forecast[] = [
                'month' => $currentMonth->copy()->addMonths($i)->format('Y-m'),
                'predicted' => (int) round($avg * (1 + ($i * 0.05))),
            ];
        }
        return $forecast;
    }

    private function historicalTrends(): array
    {
        $monthExpr = "CONVERT(VARCHAR(7), created_at, 120)";
        return Ticket::select(DB::raw("$monthExpr as month"),
            DB::raw("count(*) as created"),
            DB::raw("sum(case when resolved_at is not null then 1 else 0 end) as resolved"))
            ->groupBy(DB::raw($monthExpr))->orderBy(DB::raw($monthExpr))->get()
            ->map(fn($r) => ['month' => $r->month, 'created' => (int) $r->created, 'resolved' => (int) $r->resolved])->toArray();
    }
}
