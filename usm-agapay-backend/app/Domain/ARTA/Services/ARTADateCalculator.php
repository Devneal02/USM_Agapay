<?php

namespace App\Domain\ARTA\Services;

use App\Domain\ARTA\Exceptions\ARTAConfigurationException;
use App\Domain\Office\Models\OfficeSchedule;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class ARTADateCalculator
{
    private const string TIMEZONE = 'Asia/Manila';

    /**
     * Calculate ARTA due/warning/breach dates based on working hours.
     *
     * The timer only ticks during the office's scheduled hours (PH time).
     * Target is in working hours (e.g., 72h for "simple").
     */
    public function calculate(int $officeId, $startDate, string $classification): ARTADates
    {
        $totalNeeded = $this->targetWorkingHours($classification);
        $schedules = $this->getOfficeSchedules($officeId);

        $current = CarbonImmutable::instance($startDate)->setTimezone(self::TIMEZONE);
        $accumulated = 0.0;
        $warningThreshold = $totalNeeded * 0.8;
        $warningDate = null;

        while ($accumulated < $totalNeeded) {
            $dayOfWeek = (int) $current->dayOfWeek;
            $schedule = $schedules[$dayOfWeek] ?? null;

            if ($schedule && ! $schedule->is_closed) {
                $dayStart = $current->startOfDay();
                $openTime = $dayStart->setTimeFromTimeString($schedule->open_time);
                $closeTime = $dayStart->setTimeFromTimeString($schedule->close_time);

                if ($closeTime <= $openTime) {
                    $closeTime = $closeTime->addDay();
                }

                $dailyHours = $openTime->diffInHours($closeTime);

                if ($dailyHours > 0) {
                    $effectiveStart = $current->max($openTime);

                    if ($effectiveStart < $closeTime) {
                        $availableToday = $effectiveStart->diffInMinutes($closeTime) / 60.0;
                        $hoursToTake = min($availableToday, $totalNeeded - $accumulated);

                        $accumulated += $hoursToTake;

                        if ($warningDate === null && $accumulated >= $warningThreshold) {
                            $warningDate = $closeTime;
                        }

                        if ($accumulated >= $totalNeeded) {
                            $fractionIntoSlot = $hoursToTake / $availableToday;
                            $slotDurationMinutes = $effectiveStart->diffInMinutes($closeTime);
                            $minutesIntoSlot = (int) round($fractionIntoSlot * $slotDurationMinutes);
                            $dueDateTime = $effectiveStart->addMinutes($minutesIntoSlot);

                            return new ARTADates(
                                due_date: $dueDateTime->setTimezone('UTC'),
                                warning_date: $warningDate ? $warningDate->setTimezone('UTC') : $dueDateTime->setTimezone('UTC'),
                                breach_date: $dueDateTime->setTimezone('UTC'),
                            );
                        }
                    }
                }
            }

            $current = $current->addDay()->startOfDay();
        }

        $dueDateTime = $current;
        return new ARTADates(
            due_date: $dueDateTime->setTimezone('UTC'),
            warning_date: $warningDate ? $warningDate->setTimezone('UTC') : $dueDateTime->setTimezone('UTC'),
            breach_date: $dueDateTime->setTimezone('UTC'),
        );
    }

    /**
     * Get remaining working hours between two datetimes.
     * Only counts hours that fall within the office's scheduled hours (PH time).
     */
    public function getRemainingWorkingHours(int $officeId, $fromDate, $toDate): float
    {
        $from = CarbonImmutable::instance($fromDate)->setTimezone(self::TIMEZONE);
        $to = CarbonImmutable::instance($toDate)->setTimezone(self::TIMEZONE);

        if ($from >= $to) {
            return 0.0;
        }

        $schedules = $this->getOfficeSchedules($officeId);
        $remaining = 0.0;
        $current = $from;

        while ($current < $to) {
            $dayOfWeek = (int) $current->dayOfWeek;
            $schedule = $schedules[$dayOfWeek] ?? null;

            if ($schedule && ! $schedule->is_closed) {
                $dayStart = $current->startOfDay();
                $openTime = $dayStart->setTimeFromTimeString($schedule->open_time);
                $closeTime = $dayStart->setTimeFromTimeString($schedule->close_time);

                if ($closeTime <= $openTime) {
                    $closeTime = $closeTime->addDay();
                }

                if ($openTime < $closeTime) {
                    $periodStart = $current->max($openTime)->min($to);
                    $periodEnd = $closeTime->min($to);

                    if ($periodStart < $periodEnd) {
                        $minutesToday = $periodStart->diffInMinutes($periodEnd);
                        $remaining += $minutesToday / 60.0;
                    }
                }
            }

            $current = $current->addDay()->startOfDay();
        }

        return round($remaining, 1);
    }

    /**
     * Get the target processing time in working hours for a classification.
     *
     * "3 working days" = 72 working hours — the clock only ticks during office
     * hours (08:00–17:00 PH), so the actual calendar duration is longer.
     */
    public function targetWorkingHours(string $classification): int
    {
        return match ($classification) {
            'simple' => 72,
            'complex' => 168,
            'highly_technical' => 480,
            default => throw new InvalidArgumentException("Unsupported ARTA classification: {$classification}"),
        };
    }

    private function getOfficeSchedules(int $officeId): array
    {
        $key = "arta_schedules_{$officeId}";

        if (($schedules = request()->attributes->get($key)) !== null) {
            return $schedules;
        }

        $schedules = $this->loadOfficeSchedules($officeId);
        request()->attributes->set($key, $schedules);

        return $schedules;
    }

    private function loadOfficeSchedules(int $officeId): array
    {
        $schedules = OfficeSchedule::where('office_id', $officeId)->get()->keyBy('day_of_week')->all();

        if (empty($schedules)) {
            throw new ARTAConfigurationException("Office {$officeId} has no schedule configured. ARTA due date cannot be calculated.");
        }

        $allClosed = true;
        foreach ($schedules as $schedule) {
            if (! $schedule->is_closed) {
                $allClosed = false;
                break;
            }
        }

        if ($allClosed) {
            throw new ARTAConfigurationException("Office {$officeId} has no schedule configured. ARTA due date cannot be calculated.");
        }

        return $schedules;
    }
}
