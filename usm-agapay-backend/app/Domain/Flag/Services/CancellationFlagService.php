<?php

namespace App\Domain\Flag\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Flag\Models\FlagStatus;
use App\Domain\Office\Models\Office;
use App\Domain\Settings\Models\SystemSetting;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAssignment;
use Carbon\Carbon;

class CancellationFlagService
{
    public function calculateForOffice(int $officeId): void
    {
        $windowDays = SystemSetting::getAsInt('cancellation_flag_window_days', 30);
        $threshold = SystemSetting::getAsFloat('cancellation_flag_rate_threshold', 20);

        $windowStart = Carbon::now()->subDays($windowDays);

        $total = Ticket::where('current_office_id', $officeId)
            ->where('created_at', '>=', $windowStart)
            ->count();

        $officeInitiated = Ticket::where('current_office_id', $officeId)
            ->where('created_at', '>=', $windowStart)
            ->where('status', 'cancelled_by_office')
            ->where('cancelled_at_client_request', false)
            ->count();

        $rate = $total > 0 ? round(($officeInitiated / $total) * 100, 2) : 0.0;
        $isFlagged = $rate >= $threshold;

        FlagStatus::updateOrCreate(
            [
                'flaggable_type' => Office::class,
                'flaggable_id' => $officeId,
            ],
            [
                'cancellation_rate' => $rate,
                'is_flagged' => $isFlagged,
                'window_days' => $windowDays,
                'calculated_at' => now(),
            ],
        );
    }

    public function calculateForStaff(int $staffId): void
    {
        $windowDays = SystemSetting::getAsInt('cancellation_flag_window_days', 30);
        $threshold = SystemSetting::getAsFloat('cancellation_flag_rate_threshold', 20);

        $windowStart = Carbon::now()->subDays($windowDays);

        $ticketIds = TicketAssignment::where('staff_id', $staffId)->pluck('ticket_id');

        $total = Ticket::whereIn('id', $ticketIds)
            ->where('created_at', '>=', $windowStart)
            ->count();

        $staffInitiated = Ticket::whereIn('id', $ticketIds)
            ->where('created_at', '>=', $windowStart)
            ->where('status', 'cancelled_by_office')
            ->where('cancelled_by_user_id', $staffId)
            ->where('cancelled_at_client_request', false)
            ->count();

        $rate = $total > 0 ? round(($staffInitiated / $total) * 100, 2) : 0.0;
        $isFlagged = $rate >= $threshold;

        FlagStatus::updateOrCreate(
            [
                'flaggable_type' => User::class,
                'flaggable_id' => $staffId,
            ],
            [
                'cancellation_rate' => $rate,
                'is_flagged' => $isFlagged,
                'window_days' => $windowDays,
                'calculated_at' => now(),
            ],
        );
    }

    public function calculateAll(): void
    {
        $windowDays = SystemSetting::getAsInt('cancellation_flag_window_days', 30);
        $threshold = SystemSetting::getAsFloat('cancellation_flag_rate_threshold', 20);
        $windowStart = Carbon::now()->subDays($windowDays);

        Office::where('active', true)->each(function (Office $office) use ($windowStart, $threshold, $windowDays) {
            $total = Ticket::where('current_office_id', $office->id)
                ->where('created_at', '>=', $windowStart)
                ->count();

            $officeInitiated = Ticket::where('current_office_id', $office->id)
                ->where('created_at', '>=', $windowStart)
                ->where('status', 'cancelled_by_office')
                ->where('cancelled_at_client_request', false)
                ->count();

            $rate = $total > 0 ? round(($officeInitiated / $total) * 100, 2) : 0.0;

            FlagStatus::updateOrCreate(
                ['flaggable_type' => Office::class, 'flaggable_id' => $office->id],
                [
                    'cancellation_rate' => $rate,
                    'is_flagged' => $rate >= $threshold,
                    'window_days' => $windowDays,
                    'calculated_at' => now(),
                ],
            );
        });

        User::permission('tickets.view')->each(function (User $user) use ($windowStart, $threshold, $windowDays) {
            $ticketIds = TicketAssignment::where('staff_id', $user->id)->pluck('ticket_id');

            $total = Ticket::whereIn('id', $ticketIds)
                ->where('created_at', '>=', $windowStart)
                ->count();

            $staffInitiated = Ticket::whereIn('id', $ticketIds)
                ->where('created_at', '>=', $windowStart)
                ->where('status', 'cancelled_by_office')
                ->where('cancelled_by_user_id', $user->id)
                ->where('cancelled_at_client_request', false)
                ->count();

            $rate = $total > 0 ? round(($staffInitiated / $total) * 100, 2) : 0.0;

            FlagStatus::updateOrCreate(
                ['flaggable_type' => User::class, 'flaggable_id' => $user->id],
                [
                    'cancellation_rate' => $rate,
                    'is_flagged' => $rate >= $threshold,
                    'window_days' => $windowDays,
                    'calculated_at' => now(),
                ],
            );
        });
    }
}
