<?php

namespace Tests\Feature\ARTA;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ARTAMonitorCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_arta_monitor_marks_warnings_and_breaches(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-06-10 09:00:00'));

        $this->seed(RolePermissionSeeder::class);

        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff', 'status' => 'active']);
        $warningService = $this->createService('complex');
        $breachService = $this->createService('simple');
        $staff->offices()->attach($warningService->office);
        $staff->offices()->attach($breachService->office);

        $warningTicket = $this->createTicket($client, $warningService);
        $warningMetric = $warningTicket->artaMetric()->create([
            'start_date' => now()->subWeek()->toDateString(),
            'due_date' => now()->addDay()->toDateString(),
            'remaining_time' => 7,
            'breached' => false,
        ]);

        $breachTicket = $this->createTicket($client, $breachService);
        $breachMetric = $breachTicket->artaMetric()->create([
            'start_date' => now()->subDays(3)->toDateString(),
            'due_date' => now()->toDateString(),
            'remaining_time' => 3,
            'breached' => false,
        ]);

        $this->artisan('arta:check')
            ->expectsOutput('Processed 2 ARTA metrics. Warnings: 2. Breaches: 1.')
            ->assertSuccessful();

        $this->assertNotNull($warningMetric->refresh()->warned_at);
        $this->assertFalse($warningMetric->breached);
        $this->assertTrue($breachMetric->refresh()->breached);

        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $warningTicket->id,
            'action' => 'arta.warning',
        ]);

        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $breachTicket->id,
            'action' => 'arta.breached',
        ]);

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $client->id,
            'type' => 'arta.breached',
        ]);

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $client->id,
            'type' => 'arta.warning',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $staff->id,
            'type' => 'arta.warning',
        ]);

        CarbonImmutable::setTestNow();
    }

    private function createService(string $classification): UniversityService
    {
        $office = Office::create([
            'name' => Str::headline($classification).' Office',
            'code' => strtoupper(Str::random(3)),
            'description' => 'Office description.',
            'active' => true,
        ]);

        foreach (range(0, 6) as $day) {
            OfficeSchedule::create([
                'office_id' => $office->id,
                'day_of_week' => $day,
                'open_time' => '08:00',
                'close_time' => '17:00',
                'is_closed' => $day === 0 || $day === 6,
            ]);
        }

        return UniversityService::create([
            'office_id' => $office->id,
            'name' => Str::headline($classification).' Service',
            'description' => 'Service description.',
            'arta_classification' => $classification,
            'priority_level' => 'medium',
            'active' => true,
        ]);
    }

    private function createTicket(User $client, UniversityService $service): Ticket
    {
        return Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $service->office_id,
            'service_id' => $service->id,
            'origin_office_id' => $service->office_id,
            'current_office_id' => $service->office_id,
            'title' => 'Enrollment record request',
            'description' => 'I need a copy of my enrollment record.',
            'status' => 'in_progress',
        ]);
    }
}
