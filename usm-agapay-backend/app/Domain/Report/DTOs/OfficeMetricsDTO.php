<?php

namespace App\Domain\Report\DTOs;

class OfficeMetricsDTO
{
    public function __construct(
        public readonly int $totalTickets,
        public readonly int $submittedTickets,
        public readonly int $assignedTickets,
        public readonly int $inProgressTickets,
        public readonly int $resolvedTickets,
        public readonly int $closedTickets,
        public readonly int $overdueTickets,
        public readonly float $averageResolutionTimeHours,
        public readonly float $averageResponseTimeHours,
        public readonly float $satisfactionRating,
        public readonly int $totalStaff,
        public readonly int $activeStaff,
        public readonly array $staffAnalytics,
        public readonly array $monthlyTicketVolume,
        public readonly array $ticketCategories,
        public readonly array $ticketTrends,
        public readonly array $peakHours,
        public readonly array $resolutionTrends,
        public readonly array $ticketAging,
        public readonly array $officeWorkload,
        public readonly array $staffWorkloadDistribution,
        public readonly array $ticketEscalations,
        public readonly array $ticketReassignments,
        public readonly array $staffRankings,
    ) {}
}
