<?php

namespace App\Domain\Report\DTOs;

class UniversityMetricsDTO
{
    public function __construct(
        public readonly int $totalTickets,
        public readonly int $activeTickets,
        public readonly int $resolvedTickets,
        public readonly int $closedTickets,
        public readonly int $totalOffices,
        public readonly int $totalStaff,
        public readonly int $totalOfficeAdmins,
        public readonly float $averageResolutionTimeHours,
        public readonly float $averageResponseTimeHours,
        public readonly float $overallSatisfactionRating,
        public readonly array $officeComparisons,
        public readonly array $officeRankings,
        public readonly array $staffRankings,
        public readonly array $monthlyTrends,
        public readonly array $ticketCategories,
        public readonly array $ticketVolumeByOffice,
        public readonly array $statusDistribution,
        public readonly array $priorityDistribution,
        public readonly array $userActivity,
        public readonly array $systemUsage,
        public readonly array $peakHours,
        public readonly array $ticketForecasting,
        public readonly array $historicalTrends,
    ) {}
}
