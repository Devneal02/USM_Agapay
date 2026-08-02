<?php

namespace Tests\Unit;

use App\Domain\ARTA\Exceptions\ARTAConfigurationException;
use App\Domain\ARTA\Services\ARTADateCalculator;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ARTADateCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private ARTADateCalculator $calculator;
    private Office $office;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->calculator = new ARTADateCalculator();
        $this->office = Office::create([
            'name' => 'Test Office',
            'code' => 'TEST-' . uniqid(),
            'description' => 'Test',
            'active' => true,
        ]);
    }

    private function setupSchedule(array $openDays): void
    {
        foreach (range(0, 6) as $day) {
            OfficeSchedule::create([
                'office_id' => $this->office->id,
                'day_of_week' => $day,
                'open_time' => '08:00',
                'close_time' => '17:00',
                'is_closed' => !in_array($day, $openDays),
            ]);
        }
    }

    public function test_standard_mon_fri_simple_classification()
    {
        // 1=Mon, 2=Tue, 3=Wed, 4=Thu, 5=Fri
        $this->setupSchedule([1, 2, 3, 4, 5]);

        // Simple = 72 working hours. The clock only ticks 08:00–17:00 PH
        // (9h/day), so 72h = 8 office days starting Monday Oct 2:
        // Mon2, Tue3, Wed4, Thu5, Fri6, Mon9, Tue10, Wed11.
        $startDate = Carbon::parse('2023-10-02'); // Monday

        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');

        $this->assertEquals('2023-10-11', $dates->due_date->toDateString());
        $this->assertEquals('2023-10-11', $dates->breach_date->toDateString());

        // Warning threshold: 72 * 0.8 = 57.6h, crossed on the 7th day (Tue Oct 10).
        $this->assertEquals('2023-10-10', $dates->warning_date->toDateString());
    }

    public function test_office_closed_on_wednesdays()
    {
        // Open Mon, Tue, Thu, Fri
        $this->setupSchedule([1, 2, 4, 5]);

        // Simple = 72h / 9h per day = 8 open days from Monday Oct 2:
        // Mon2, Tue3, Thu5, Fri6, Mon9, Tue10, Thu12, Fri13.
        $startDate = Carbon::parse('2023-10-02'); // Monday

        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');

        $this->assertEquals('2023-10-13', $dates->due_date->toDateString());
    }

    public function test_office_with_weekends_open()
    {
        // Open Sat, Sun only (non-standard)
        // 0=Sun, 6=Sat
        $this->setupSchedule([0, 6]);

        // Simple = 72h / 9h per day = 8 open days starting Friday Oct 6
        // (Fri is closed): Sat7, Sun8, Sat14, Sun15, Sat21, Sun22, Sat28, Sun29.
        $startDate = Carbon::parse('2023-10-06'); // Friday

        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');

        $this->assertEquals('2023-10-29', $dates->due_date->toDateString());
    }

    public function test_start_date_on_friday_with_mon_fri_office()
    {
        $this->setupSchedule([1, 2, 3, 4, 5]);

        // Complex = 168h / 9h per day = 18.67 → 19 open days. Starting on
        // Friday Oct 6 the days are: Fri6, then Mon9..Fri13, Mon16..Fri20,
        // Mon23..Fri27, Mon30, Tue31, and finally Wed Nov 1.
        $startDate = Carbon::parse('2023-10-06'); // Friday

        $dates = $this->calculator->calculate($this->office->id, $startDate, 'complex');

        $this->assertEquals('2023-11-01', $dates->due_date->toDateString());
    }

    public function test_highly_technical_spanning_multiple_closed_days()
    {
        // Mon, Wed, Fri only
        $this->setupSchedule([1, 3, 5]);

        $startDate = Carbon::parse('2023-10-02'); // Monday

        // Highly technical = 480h / 9h per day = 53.33 → 54 open days at
        // 3 per week = 18 weeks. Day 54 lands on Friday Feb 2, 2024.
        $dates = $this->calculator->calculate($this->office->id, $startDate, 'highly_technical');

        $this->assertEquals('2024-02-02', $dates->due_date->toDateString());

        // Warning threshold: 480 * 0.8 = 384h, crossed on the 43rd open day
        // (42 open days = 14 weeks through Fri Dec 29, 2023; the 43rd is Mon Jan 8, 2024).
        $this->assertEquals('2024-01-08', $dates->warning_date->toDateString());
    }

    public function test_exception_thrown_when_no_schedule_exists()
    {
        $this->expectException(ARTAConfigurationException::class);
        $this->calculator->calculate($this->office->id, now(), 'simple');
    }

    public function test_exception_thrown_when_all_days_closed()
    {
        $this->setupSchedule([]); // empty array = all days closed
        
        $this->expectException(ARTAConfigurationException::class);
        $this->calculator->calculate($this->office->id, now(), 'simple');
    }
}
