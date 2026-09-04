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

        // simple = 72 working hours at 9h/day (08:00–17:00) =
        // 8 working days, starting Monday 2023-10-02 (08:00 PH).
        $startDate = Carbon::parse('2023-10-02'); // Monday

        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');

        // Accumulated: Mon 2, Tue 3, Wed 4, Thu 5, Fri 6, Mon 9, Tue 10 (63h),
        // then Wed 11 completes 72h.
        $this->assertEquals('2023-10-11', $dates->due_date->toDateString()); // Wednesday
        $this->assertEquals('2023-10-11', $dates->breach_date->toDateString());

        // 72h * 0.8 = 57.6h threshold crossed on Tue 10.
        $this->assertEquals('2023-10-10', $dates->warning_date->toDateString()); // Tuesday
    }

    public function test_office_closed_on_wednesdays()
    {
        // Open Mon, Tue, Thu, Fri
        $this->setupSchedule([1, 2, 4, 5]);

        // Start on Monday. simple=72h. Skipping Wednesdays delays the due date.
        $startDate = Carbon::parse('2023-10-02'); // Monday

        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');

        // Mon2,Tue3,Thu5,Fri6 = 36h; Mon9,Tue10,Thu12,Fri13 completes 72h.
        $this->assertEquals('2023-10-13', $dates->due_date->toDateString()); // Friday
    }

    public function test_office_with_weekends_open()
    {
        // Open Sat, Sun only (non-standard)
        // 0=Sun, 6=Sat
        $this->setupSchedule([0, 6]);

        // Start on Friday. simple=72h on 9h/weekend-day = 8 weekend days.
        $startDate = Carbon::parse('2023-10-06'); // Friday

        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');

        // Sat7,Sun8,14,15,21,22,28,29 = 72h.
        $this->assertEquals('2023-10-29', $dates->due_date->toDateString());
    }

    public function test_start_date_on_friday_with_mon_fri_office()
    {
        $this->setupSchedule([1, 2, 3, 4, 5]);

        // Start Friday. complex = 168 working hours over Mon–Fri working days.
        $startDate = Carbon::parse('2023-10-06'); // Friday

        $dates = $this->calculator->calculate($this->office->id, $startDate, 'complex');

        // 168h at 9h/day = ~18.7 days: due after Wed 2023-11-01.
        $this->assertEquals('2023-11-01', $dates->due_date->toDateString());
    }

    public function test_highly_technical_spanning_multiple_closed_days()
    {
        // Mon, Wed, Fri only
        $this->setupSchedule([1, 3, 5]);

        $startDate = Carbon::parse('2023-10-02'); // Monday

        // 480h at 9h/day across Mon/Wed/Fri working days.
        $dates = $this->calculator->calculate($this->office->id, $startDate, 'highly_technical');

        // Full days run through 2024-01-31 (477h); Fri 2024-02-02 completes 480h.
        $this->assertEquals('2024-02-02', $dates->due_date->toDateString());

        // 480h * 0.8 = 384h — threshold crossed on Mon 2024-01-08.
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
