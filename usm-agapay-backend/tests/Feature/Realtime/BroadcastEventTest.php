<?php

namespace Tests\Feature\Realtime;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Service\Models\Service as UniversityService;
use App\Events\NotificationSent;
use App\Events\TicketAssigned;
use App\Events\TicketStatusChanged;
use App\Events\TicketUpdated;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BroadcastEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_create_and_open_dispatch_realtime_events(): void
    {
        $this->seed(RolePermissionSeeder::class);

        Event::fake([
            NotificationSent::class,
            TicketStatusChanged::class,
            TicketUpdated::class,
        ]);

        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $staff = User::factory()->create(['role' => 'office_admin', 'status' => 'active']);
        $staff->offices()->attach($service->office);

        Sanctum::actingAs($client);

        $ticketId = $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Enrollment record request',
            'description' => 'I need a copy of my enrollment record for scholarship processing.',
        ])
            ->assertCreated()
            ->json('data.id');

        Event::assertDispatched(NotificationSent::class);
        Event::assertDispatched(TicketUpdated::class);

        Sanctum::actingAs($staff);

        $this->postJson("/api/tickets/{$ticketId}/open")
            ->assertOk();

        Event::assertDispatched(TicketStatusChanged::class, fn (TicketStatusChanged $event) => $event->status === 'open');
    }

    private function createService(): UniversityService
    {
        $office = Office::create([
            'name' => 'Registrar',
            'code' => 'REG',
            'description' => 'Registrar office.',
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
            'name' => 'Transcript Request',
            'description' => 'Request an official transcript of records.',
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'active' => true,
        ]);
    }
}
