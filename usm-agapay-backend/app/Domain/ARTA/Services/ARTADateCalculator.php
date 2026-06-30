<?php

namespace App\Domain\ARTA\Services;

use App\Domain\ARTA\Exceptions\ARTAConfigurationException;
use App\Domain\Office\Models\OfficeSchedule;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class ARTADateCalculator
{
    /**
     * Calculate the exact ARTA dates strictly using the office's configured schedule.
     *
     * @param int $officeId
     * @param Carbon|CarbonImmutable $startDate
     * @param string $classification 'simple', 'complex', 'highly_technical'
     * @return ARTADates
     */
    public function calculate(int $officeId, $startDate, string $classification): ARTADates
    {
        $allowedDays = $this->targetWorkingDays($classification);
        $schedules = $this->getOfficeSchedules($officeId);
        
        $currentDate = CarbonImmutable::instance($startDate)->startOfDay();
        
        $workingDayCount = 0;
        $warningThreshold = (int) floor($allowedDays * 0.8);
        
        $warningDate = null;
        
        while ($workingDayCount < $allowedDays) {
            $currentDate = $currentDate->addDay();
            
            // dayOfWeek returns 0 (Sunday) to 6 (Saturday) in Carbon
            $dayOfWeek = $currentDate->dayOfWeek;
            
            if (isset($schedules[$dayOfWeek]) && ! $schedules[$dayOfWeek]->is_closed) {
                $workingDayCount++;
            }
            
            if ($workingDayCount === $warningThreshold && $warningDate === null) {
                $warningDate = $currentDate;
            }
        }
        
        // If the threshold was somehow 0, fallback to current date.
        if ($warningDate === null) {
            $warningDate = $currentDate;
        }

        return new ARTADates(
            due_date: $currentDate,
            warning_date: $warningDate,
            breach_date: $currentDate
        );
    }

    /**
     * Get the number of working days between two dates.
     * 
     * @param int $officeId
     * @param Carbon|CarbonImmutable $fromDate
     * @param Carbon|CarbonImmutable $toDate
     * @return int
     */
    public function getRemainingWorkingDays(int $officeId, $fromDate, $toDate): int
    {
        $schedules = $this->getOfficeSchedules($officeId);
        
        $start = CarbonImmutable::instance($fromDate)->startOfDay();
        $end = CarbonImmutable::instance($toDate)->startOfDay();
        
        if ($start->greaterThanOrEqualTo($end)) {
            return 0;
        }
        
        $workingDays = 0;
        $current = $start;
        
        while ($current->lessThan($end)) {
            $current = $current->addDay();
            
            $dayOfWeek = $current->dayOfWeek;
            
            if (isset($schedules[$dayOfWeek]) && ! $schedules[$dayOfWeek]->is_closed) {
                $workingDays++;
            }
        }
        
        return $workingDays;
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

    /**
     * @param int $officeId
     * @return array<int, OfficeSchedule>
     */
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
