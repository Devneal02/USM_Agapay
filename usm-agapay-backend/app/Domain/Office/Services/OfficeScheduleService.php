<?php

namespace App\Domain\Office\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Ticket\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class OfficeScheduleService
{
    public function isOfficeOpen(int $officeId, ?Carbon $now = null): bool
    {
        $now = ($now ?? \Carbon\Carbon::now())->timezone('Asia/Manila');

        $dayOfWeek = (int) $now->dayOfWeek;

        $schedule = OfficeSchedule::where('office_id', $officeId)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        // No schedule configured → open by default.
        if (! $schedule) {
            return true;
        }

        // Schedule explicitly marks the day as closed.
        if ($schedule->is_closed) {
            return false;
        }

        $currentTime = $now->format('H:i');
        $openTime = Carbon::parse($schedule->open_time)->format('H:i');
        $closeTime = Carbon::parse($schedule->close_time)->format('H:i');

        return $currentTime >= $openTime && $currentTime < $closeTime;
    }

    public function ensureOfficeIsOpen(int $officeId, ?User $actor = null, ?Carbon $now = null): void
    {
        if ($actor && $actor->isSystemAdmin()) {
            return;
        }

        if (! $this->isOfficeOpen($officeId, $now)) {
            throw ValidationException::withMessages([
                'office' => 'The office is currently closed. Please try again during office hours.',
            ]);
        }
    }

    public function ensureTicketOfficeIsOpen(Ticket $ticket, ?User $actor = null, ?Carbon $now = null): void
    {
        $this->ensureOfficeIsOpen($ticket->current_office_id, $actor, $now);
    }
}
