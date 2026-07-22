<?php

namespace App\Domain\Report\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Flag\Models\FlagStatus;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAssignment;
use App\Domain\Evaluation\Models\TicketEvaluation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StaffPerformanceService
{
    public function metricsForStaff(int $staffId, array $filters = []): array
    {
        $user = User::findOrFail($staffId);
        $ticketIds = TicketAssignment::where('staff_id', $staffId)->pluck('ticket_id');

        $tickets = Ticket::whereIn('id', $ticketIds)
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('created_at', '<', Carbon::parse($v)->addDay()))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('name', $v)))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->whereHas('service', fn($sq) => $sq->where('priority_level', $v)))
            ->get();

        $totalAssigned = $tickets->count();
        $totalOpen = $tickets->whereIn('status', ['open'])->count();
        $totalInProgress = $tickets->whereIn('status', ['in_progress'])->count();
        $totalResolved = $tickets->whereIn('status', ['resolved', 'closed'])->count();
        $totalClosed = $tickets->where('status', 'closed')->count();

        $overdue = $tickets->filter(fn($t) => $t->artaMetric && $t->artaMetric->breached)->count();

        $avgResponseTime = $this->calculateAverageResponseTime($staffId, $tickets);
        $avgResolutionTime = $this->calculateAverageResolutionTime($tickets);
        $completionRate = $totalAssigned > 0 ? round(($totalResolved / $totalAssigned) * 100, 2) : 0;

        $firstTicket = $tickets->sortBy('created_at')->first();
        $daysActive = $firstTicket ? max(1, now()->diffInDays(Carbon::parse($firstTicket->created_at))) : 1;
        $avgTicketsPerDay = round($totalResolved / $daysActive, 2);

        $categoryCounts = $tickets->groupBy(fn($t) => $t->service?->name ?? 'Unknown')
            ->map(fn($group) => $group->count())
            ->sortDesc();
        $mostCommonCategory = $categoryCounts->keys()->first() ?? 'N/A';

        $satisfaction = $this->calculateSatisfaction($tickets->pluck('id')->toArray());

        $monthlyTickets = $this->monthlyTicketCounts($tickets);
        $statusDistribution = $this->statusDistribution($tickets);
        $resolutionTrend = $this->resolutionTrend($tickets);
        $categoryDistribution = $this->categoryDistribution($tickets);
        $dailyProductivity = $this->dailyProductivity($tickets);
        $weeklyTrend = $this->weeklyTrend($tickets);

        $recentTickets = $tickets->sortByDesc('updated_at')->take(20)->map(fn($t) => [
            'id' => $t->id,
            'title' => $t->title,
            'category' => $t->service?->name ?? '—',
            'student' => $t->client?->name ?? '—',
            'date_assigned' => $t->assignment?->assigned_at?->toIso8601String(),
            'date_resolved' => $t->resolved_at?->toIso8601String(),
            'processing_time' => $this->processingTime($t),
            'status' => $t->status,
        ])->values()->toArray();

        $flag = FlagStatus::where('flaggable_type', User::class)
            ->where('flaggable_id', $staffId)
            ->first();

        return [
            'total_assigned' => $totalAssigned,
            'total_open' => $totalOpen,
            'total_in_progress' => $totalInProgress,
            'total_resolved' => $totalResolved,
            'total_closed' => $totalClosed,
            'total_overdue' => $overdue,
            'average_response_time_hours' => $avgResponseTime,
            'average_resolution_time_hours' => $avgResolutionTime,
            'completion_rate' => $completionRate,
            'average_tickets_per_day' => $avgTicketsPerDay,
            'most_common_category' => $mostCommonCategory,
            'satisfaction_rating' => $satisfaction,
            'monthly_tickets' => $monthlyTickets,
            'status_distribution' => $statusDistribution,
            'resolution_trend' => $resolutionTrend,
            'category_distribution' => $categoryDistribution,
            'daily_productivity' => $dailyProductivity,
            'weekly_trend' => $weeklyTrend,
            'recent_tickets' => $recentTickets,
            'cancellation_flag' => $flag ? [
                'cancellation_rate' => (float) $flag->cancellation_rate,
                'is_flagged' => $flag->is_flagged,
                'window_days' => $flag->window_days,
                'calculated_at' => $flag->calculated_at?->toIso8601String(),
            ] : null,
        ];
    }

    private function calculateAverageResponseTime(int $staffId, $tickets): float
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

    private function calculateAverageResolutionTime($tickets): float
    {
        $times = [];
        foreach ($tickets as $ticket) {
            if ($ticket->resolved_at && $ticket->created_at) {
                $times[] = $ticket->created_at->diffInHours($ticket->resolved_at);
            }
        }
        return count($times) > 0 ? round(array_sum($times) / count($times), 2) : 0;
    }

    private function calculateSatisfaction(array $ticketIds): float
    {
        $evaluations = TicketEvaluation::whereIn('ticket_id', $ticketIds)
            ->with('responses')
            ->get();

        $totalScore = 0;
        $count = 0;
        foreach ($evaluations as $evaluation) {
            foreach ($evaluation->responses as $response) {
                if (is_numeric($response->answer_value)) {
                    $totalScore += (float) $response->answer_value;
                    $count++;
                }
            }
        }
        return $count > 0 ? round($totalScore / $count, 2) : 0;
    }

    private function monthlyTicketCounts($tickets): array
    {
        return $tickets->groupBy(fn($t) => $t->created_at->format('Y-m'))
            ->map(fn($g, $k) => ['month' => $k, 'total' => $g->count()])
            ->sortBy('month')
            ->values()
            ->toArray();
    }

    private function statusDistribution($tickets): array
    {
        return $tickets->groupBy('status')
            ->map(fn($g, $k) => ['status' => $k, 'count' => $g->count()])
            ->values()
            ->toArray();
    }

    private function resolutionTrend($tickets): array
    {
        $resolved = $tickets->filter(fn($t) => $t->resolved_at);
        $grouped = $resolved->groupBy(fn($t) => $t->resolved_at->format('Y-m'));
        return $grouped->map(fn($g, $k) => ['month' => $k, 'count' => $g->count()])
            ->values()->toArray();
    }

    private function categoryDistribution($tickets): array
    {
        return $tickets->groupBy(fn($t) => $t->service?->name ?? 'Unknown')
            ->map(fn($g, $k) => ['category' => $k, 'count' => $g->count()])
            ->values()->toArray();
    }

    private function dailyProductivity($tickets): array
    {
        $resolved = $tickets->filter(fn($t) => $t->resolved_at);
        $grouped = $resolved->groupBy(fn($t) => $t->resolved_at->format('Y-m-d'));
        return $grouped->sortKeys()->map(fn($g, $k) => ['date' => $k, 'count' => $g->count()])
            ->values()->toArray();
    }

    private function weeklyTrend($tickets): array
    {
        $resolved = $tickets->filter(fn($t) => $t->resolved_at);
        $grouped = $resolved->groupBy(fn($t) => $t->resolved_at->format('Y-W'));
        return $grouped->map(fn($g, $k) => ['week' => $k, 'count' => $g->count()])
            ->values()->toArray();
    }

    private function processingTime($ticket): string
    {
        if (!$ticket->resolved_at || !$ticket->created_at) return '—';
        $hours = $ticket->created_at->diffInHours($ticket->resolved_at);
        if ($hours < 24) return "{$hours}h";
        $days = floor($hours / 24);
        $remHours = $hours % 24;
        return "{$days}d {$remHours}h";
    }
}
