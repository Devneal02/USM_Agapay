<?php

namespace App\Domain\Office\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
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

        if ($closeTime <= $openTime) {
            return $currentTime >= $openTime || $currentTime < $closeTime;
        }

        return $currentTime >= $openTime && $currentTime < $closeTime;
    }

    public function ensureOfficeIsOpen(int $officeId, ?User $actor = null, ?Carbon $now = null): void
    {
        if ($actor && $actor->hasPermissionTo('offices.edit')) {
            return;
        }

        if (! $this->isOfficeOpen($officeId, $now)) {
            $office = Office::with('schedules')->find($officeId);
            $name = $office?->name ?? 'Office';
            $time = ($now ?? now())->setTimezone('Asia/Manila');
            $day = $time->dayOfWeek;
            $schedule = $office?->schedules?->firstWhere('day_of_week', $day);
            $hours = $schedule && $schedule->open_time && $schedule->close_time
                ? $this->formatTime12($schedule->open_time) . ' – ' . $this->formatTime12($schedule->close_time)
                : null;
            $message = $hours
                ? __(':office is currently closed. Office hours: :hours. Please try again during office hours.', ['office' => $name, 'hours' => $hours])
                : __(':office is currently closed. Please try again during office hours.', ['office' => $name]);
            throw ValidationException::withMessages([
                'office' => $message,
            ]);
        }
    }

    private function formatTime12(string $time): string
    {
        return Carbon::parse($time)->format('g:i A');
    }

    public function ensureTicketOfficeIsOpen(Ticket $ticket, ?User $actor = null, ?Carbon $now = null): void
    {
        $this->ensureOfficeIsOpen($ticket->current_office_id, $actor, $now);
    }
}
