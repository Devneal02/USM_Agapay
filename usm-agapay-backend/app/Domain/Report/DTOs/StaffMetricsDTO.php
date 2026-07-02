<?php

namespace App\Domain\Report\DTOs;

class StaffMetricsDTO
{
    public function __construct(
        public readonly int $totalAssigned,
        public readonly int $totalOpen,
        public readonly int $totalInProgress,
        public readonly int $totalResolved,
        public readonly int $totalClosed,
        public readonly int $totalOverdue,
        public readonly float $averageResponseTimeHours,
        public readonly float $averageResolutionTimeHours,
        public readonly float $completionRate,
        public readonly float $averageTicketsPerDay,
        public readonly string $mostCommonCategory,
        public readonly float $satisfactionRating,
        public readonly array $monthlyTickets,
        public readonly array $statusDistribution,
        public readonly array $resolutionTrend,
        public readonly array $categoryDistribution,
        public readonly array $dailyProductivity,
        public readonly array $weeklyTrend,
        public readonly array $recentTickets,
    ) {}
}
