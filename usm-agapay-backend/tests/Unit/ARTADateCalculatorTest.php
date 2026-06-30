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

        // Start on Monday, expect due date on Thursday (Mon+3 working days: Tue, Wed, Thu)
        $startDate = Carbon::parse('2023-10-02'); // Monday
        
        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');
        
        $this->assertEquals('2023-10-05', $dates->due_date->toDateString()); // Thursday
        $this->assertEquals('2023-10-05', $dates->breach_date->toDateString());
        
        // 3 days * 0.8 = 2.4 => floor = 2 days. 
        // Mon + 2 working days = Wed.
        $this->assertEquals('2023-10-04', $dates->warning_date->toDateString()); // Wednesday
    }

    public function test_office_closed_on_wednesdays()
    {
        // Open Mon, Tue, Thu, Fri
        $this->setupSchedule([1, 2, 4, 5]);

        // Start on Monday. simple=3. Working days should be: Tue, Thu, Fri.
        $startDate = Carbon::parse('2023-10-02'); // Monday
        
        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');
        
        $this->assertEquals('2023-10-06', $dates->due_date->toDateString()); // Friday
    }

    public function test_office_with_weekends_open()
    {
        // Open Sat, Sun only (non-standard)
        // 0=Sun, 6=Sat
        $this->setupSchedule([0, 6]);

        // Start on Friday. simple=3. Working days: Sat, Sun, Sat.
        $startDate = Carbon::parse('2023-10-06'); // Friday
        
        $dates = $this->calculator->calculate($this->office->id, $startDate, 'simple');
        
        // Next Sat is 2023-10-07. Next Sun is 2023-10-08. Next Sat is 2023-10-14.
        $this->assertEquals('2023-10-14', $dates->due_date->toDateString());
    }

    public function test_start_date_on_friday_with_mon_fri_office()
    {
        $this->setupSchedule([1, 2, 3, 4, 5]);

        // Start on Friday. Next working days: Mon.
        $startDate = Carbon::parse('2023-10-06'); // Friday
        
        // Let's test complex (7 days). 
        // Mon (1), Tue (2), Wed (3), Thu (4), Fri (5), Mon (6), Tue (7).
        // Due date: Tue, Oct 17.
        $dates = $this->calculator->calculate($this->office->id, $startDate, 'complex');
        
        $this->assertEquals('2023-10-17', $dates->due_date->toDateString());
    }

    public function test_highly_technical_spanning_multiple_closed_days()
    {
        // Mon, Wed, Fri only
        $this->setupSchedule([1, 3, 5]);

        $startDate = Carbon::parse('2023-10-02'); // Monday
        
        // 20 working days. 3 days a week.
        // Needs almost 7 weeks.
        $dates = $this->calculator->calculate($this->office->id, $startDate, 'highly_technical');
        
        // 20 days: 
        // W1: Wed, Fri (2)
        // W2: Mon, Wed, Fri (5)
        // W3: Mon, Wed, Fri (8)
        // W4: Mon, Wed, Fri (11)
        // W5: Mon, Wed, Fri (14)
        // W6: Mon, Wed, Fri (17)
        // W7: Mon, Wed, Fri (20)
        
        // End of W7 Friday is exactly 20 days.
        // W1 = Oct 2 week. W7 = 6 weeks later. 
        // Oct 2 + 42 days = Nov 13 (Mon). 
        // W7 Wed = Nov 15, W7 Fri = Nov 17.
        $this->assertEquals('2023-11-17', $dates->due_date->toDateString());
        
        // Warning threshold: floor(20 * 0.8) = 16 days.
        // W6 Mon = 15th day. W6 Wed = 16th day.
        // W6 Wed = Nov 8.
        $this->assertEquals('2023-11-08', $dates->warning_date->toDateString());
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
