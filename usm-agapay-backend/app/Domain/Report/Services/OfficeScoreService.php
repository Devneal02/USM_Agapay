<?php

namespace App\Domain\Report\Services;

use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeStat;
use App\Domain\Ticket\Models\Ticket;
use Carbon\Carbon;

class OfficeScoreService
{
    /**
     * Recalculate statistics for an office based on the last 30 days of data.
     */
    public function recalculate(int $officeId): void
    {
        $thirtyDaysAgo = now()->subDays(30);

        // Tickets currently belonging to this office over the last 30 days.
        // The active office is tracked by current_office_id; office_id is the
        // original intake office and can differ after transfers.
        $tickets = Ticket::where('current_office_id', $officeId)
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->with('artaMetric')
            ->get();

        $totalTickets = $tickets->count();
        $resolvedCount = 0;
        $totalResolutionHours = 0;
        $totalBreaches = 0;

        foreach ($tickets as $ticket) {
            // Count breaches
            if ($ticket->artaMetric && $ticket->artaMetric->breached) {
                $totalBreaches++;
            }

            // A ticket is considered resolved if it has a resolved_at timestamp
            if ($ticket->resolved_at) {
                $resolvedCount++;
                
                $created = Carbon::parse($ticket->created_at);
                $resolved = Carbon::parse($ticket->resolved_at);
                
                $totalResolutionHours += $resolved->diffInHours($created);
            }
        }

        $resolutionRate = $totalTickets > 0 ? ($resolvedCount / $totalTickets) * 100 : 0;
        $averageResolutionTime = $resolvedCount > 0 ? ($totalResolutionHours / $resolvedCount) : 0;

        $stat = OfficeStat::updateOrCreate(
            ['office_id' => $officeId],
            [
                'resolution_rate_percentage' => round($resolutionRate, 2),
                'average_resolution_time_hours' => round($averageResolutionTime, 2),
                'total_breaches' => $totalBreaches,
                'last_calculated_at' => now(),
            ]
        );
        
        event(new \App\Events\OfficeScoreUpdated($stat));
    }
}
