<?php

namespace Tests\Feature\Notification;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Service\Models\Service as UniversityService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Ticket/notification routes are permission-gated; roles must be
        // seeded so factory users (role column) get their Spatie roles.
        $this->seed(RolePermissionSeeder::class);
        // Ticket creation runs the office-open / ARTA checks; pin the clock to
        // PH business hours (02:00 UTC = 10:00 PH) on a Tuesday (PH).
        Carbon::setTestNow(Carbon::parse('Tuesday 2026-06-16 02:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_ticket_actions_create_and_read_notifications(): void
    {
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

        Sanctum::actingAs($staff);

        $notificationId = $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'ticket.created')
            ->assertJsonPath('data.0.data.ticket_id', $ticketId)
            ->assertJsonPath('total', 1)
            ->json('data.0.id');

        $this->patchJson("/api/notifications/{$notificationId}/read")
            ->assertOk()
            ->assertJsonPath('data.id', $notificationId);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.read_at', fn (?string $readAt) => $readAt !== null);

        $this->postJson("/api/tickets/{$ticketId}/open")
            ->assertOk();

        Sanctum::actingAs($client);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'ticket.opened')
            ->assertJsonPath('data.0.data.ticket_id', $ticketId);

        $this->patchJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('message', 'Notifications marked as read.');
    }

    private function createService(): UniversityService
    {
        $office = Office::create([
            'name' => 'Registrar',
            'code' => 'REG',
            'description' => 'Registrar description.',
            'active' => true,
        ]);

        foreach (range(1, 5) as $dayOfWeek) {
            OfficeSchedule::create([
                'office_id' => $office->id,
                'day_of_week' => $dayOfWeek,
                'is_closed' => false,
                'open_time' => '08:00',
                'close_time' => '17:00',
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
