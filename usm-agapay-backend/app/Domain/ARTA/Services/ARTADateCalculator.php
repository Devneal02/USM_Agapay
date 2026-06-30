<?php

namespace App\Domain\ARTA\Services;

use App\Domain\ARTA\Exceptions\ARTAConfigurationException;
use App\Domain\Office\Models\OfficeSchedule;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class ARTADateCalculator
{
    public function calculate(int $officeId, $startDate, string $classification): ARTADates
    {
        $totalNeeded = $this->targetWorkingDays($classification);
        $schedules = $this->getOfficeSchedules($officeId);

        $current = CarbonImmutable::instance($startDate);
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
                $dailyHours = $openTime->diffInHours($closeTime);

                if ($dailyHours > 0) {
                    $effectiveStart = $current->max($openTime);

                    if ($effectiveStart < $closeTime) {
                        $isFirstDay = $accumulated === 0.0;

                        if ($isFirstDay) {
                            $availableToday = $effectiveStart->diffInHours($closeTime);
                            $contribution = min(1.0, $availableToday / $dailyHours);
                        } else {
                            $contribution = 1.0;
                        }

                        $accumulated += $contribution;

                        if ($warningDate === null && $accumulated >= $warningThreshold) {
                            $warningDate = $closeTime;
                        }

                        if ($accumulated >= $totalNeeded) {
                            $excess = $accumulated - $totalNeeded;
                            $fractionNeededOfDay = $contribution - $excess;

                            $periodStart = $isFirstDay ? $effectiveStart : $openTime;
                            $periodDurationHours = $periodStart->diffInHours($closeTime);
                            $hoursIntoPeriod = ($fractionNeededOfDay / $contribution) * $periodDurationHours;
                            $dueDateTime = $periodStart->addMinutes((int) round($hoursIntoPeriod * 60));

                            return new ARTADates(
                                due_date: $dueDateTime,
                                warning_date: $warningDate ?? $dueDateTime,
                                breach_date: $dueDateTime,
                            );
                        }
                    }
                }
            }

            $current = $current->addDay()->startOfDay();
        }

        $dueDateTime = $current;
        return new ARTADates(
            due_date: $dueDateTime,
            warning_date: $warningDate ?? $dueDateTime,
            breach_date: $dueDateTime,
        );
    }

    /**
     * Get remaining working days (as a float) between two datetimes.
     */
    public function getRemainingWorkingDays(int $officeId, $fromDate, $toDate): float
    {
        $from = CarbonImmutable::instance($fromDate);
        $to = CarbonImmutable::instance($toDate);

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
                $dailyHours = $openTime->diffInHours($closeTime);

                if ($dailyHours > 0) {
                    $periodStart = $current->max($openTime)->min($to);
                    $periodEnd = $closeTime->min($to);

                    if ($periodStart < $periodEnd) {
                        $hoursToday = $periodStart->diffInMinutes($periodEnd) / 60.0;
                        $remaining += $hoursToday / $dailyHours;
                    }
                }
            }

            $current = $current->addDay()->startOfDay();
        }

        return round($remaining, 1);
    }

    public function targetWorkingDays(string $classification): int
    {
        return match ($classification) {
            'simple' => 3,
            'complex' => 7,
            'highly_technical' => 20,
            default => throw new InvalidArgumentException("Unsupported ARTA classification: {$classification}"),
        };
    }

    private function getOfficeSchedules(int $officeId): array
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
