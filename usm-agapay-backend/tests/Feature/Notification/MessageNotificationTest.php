<?php

namespace Tests\Feature\Notification;

use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MessageNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        // Ticket open/assign actions run the office-open check; pin the clock
        // to PH business hours (02:00 UTC = 10:00 PH) on a Tuesday (PH).
        Carbon::setTestNow(Carbon::parse('Tuesday 2026-06-16 02:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_new_comment_creates_notification_for_client(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $admin = User::factory()->create(['role' => 'office_admin', 'status' => 'active']);
        $service = $this->createService();
        $admin->offices()->attach($service->office);
        $staff->offices()->attach($service->office);
        $ticket = $this->createTicket($client, $service);

        // Open and assign ticket.
        Sanctum::actingAs($admin);
        $this->postJson("/api/tickets/{$ticket->id}/open")->assertOk();
        $this->postJson("/api/office/tickets/{$ticket->id}/assign", [
            'staff_id' => $staff->id,
        ])->assertOk();

        // Staff comments on the ticket.
        Sanctum::actingAs($staff);
        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'Hello from staff.',
        ])->assertOk();

        // Client should receive a notification.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $client->id,
            'type' => 'ticket.new_message',
            'ticket_id' => $ticket->id,
            'message_count' => 1,
        ]);

        // Staff should NOT receive a notification (they sent the message).
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $staff->id,
            'type' => 'ticket.new_message',
            'ticket_id' => $ticket->id,
        ]);
    }

    public function test_new_comment_creates_notification_for_assigned_staff(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $admin = User::factory()->create(['role' => 'office_admin', 'status' => 'active']);
        $service = $this->createService();
        $admin->offices()->attach($service->office);
        $staff->offices()->attach($service->office);
        $ticket = $this->createTicket($client, $service);

        // Open and assign ticket.
        Sanctum::actingAs($admin);
        $this->postJson("/api/tickets/{$ticket->id}/open")->assertOk();
        $this->postJson("/api/office/tickets/{$ticket->id}/assign", [
            'staff_id' => $staff->id,
        ])->assertOk();

        // Client comments on the ticket.
        Sanctum::actingAs($client);
        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'Hello from client.',
        ])->assertOk();

        // Staff should receive a notification.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $staff->id,
            'type' => 'ticket.new_message',
            'ticket_id' => $ticket->id,
            'message_count' => 1,
        ]);

        // Client should NOT receive a notification (they sent the message).
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $client->id,
            'type' => 'ticket.new_message',
            'ticket_id' => $ticket->id,
        ]);
    }

    public function test_second_comment_upserts_notification(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $admin = User::factory()->create(['role' => 'office_admin', 'status' => 'active']);
        $service = $this->createService();
        $admin->offices()->attach($service->office);
        $staff->offices()->attach($service->office);
        $ticket = $this->createTicket($client, $service);

        // Open and assign ticket.
        Sanctum::actingAs($admin);
        $this->postJson("/api/tickets/{$ticket->id}/open")->assertOk();
        $this->postJson("/api/office/tickets/{$ticket->id}/assign", [
            'staff_id' => $staff->id,
        ])->assertOk();

        // Staff comments twice.
        Sanctum::actingAs($staff);
        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'First message.',
        ])->assertOk();

        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'Second message.',
        ])->assertOk();

        // Only ONE notification for the client with message_count = 2.
        $notifications = Notification::where('user_id', $client->id)
            ->where('type', 'ticket.new_message')
            ->where('ticket_id', $ticket->id)
            ->get();

        $this->assertCount(1, $notifications);
        $this->assertEquals(2, $notifications->first()->message_count);
    }

    public function test_read_notification_resets_on_new_message(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $admin = User::factory()->create(['role' => 'office_admin', 'status' => 'active']);
        $service = $this->createService();
        $admin->offices()->attach($service->office);
        $staff->offices()->attach($service->office);
        $ticket = $this->createTicket($client, $service);

        // Open and assign ticket.
        Sanctum::actingAs($admin);
        $this->postJson("/api/tickets/{$ticket->id}/open")->assertOk();
        $this->postJson("/api/office/tickets/{$ticket->id}/assign", [
            'staff_id' => $staff->id,
        ])->assertOk();

        // Staff comments, client reads it.
        Sanctum::actingAs($staff);
        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'First message.',
        ])->assertOk();

        Sanctum::actingAs($client);
        $notificationId = Notification::where('user_id', $client->id)
            ->where('type', 'ticket.new_message')
            ->where('ticket_id', $ticket->id)
            ->value('id');

        $this->patchJson("/api/notifications/{$notificationId}/read")->assertOk();

        // Staff comments again.
        Sanctum::actingAs($staff);
        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'Second message.',
        ])->assertOk();

        // Should create a NEW notification (old one was read).
        $notifications = Notification::where('user_id', $client->id)
            ->where('type', 'ticket.new_message')
            ->where('ticket_id', $ticket->id)
            ->get();

        $this->assertCount(2, $notifications);
    }

    public function test_office_admins_receive_message_notifications(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $admin = User::factory()->create(['role' => 'office_admin', 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $service = $this->createService();
        $admin->offices()->attach($service->office);
        $staff->offices()->attach($service->office);

        $ticket = $this->createTicket($client, $service);

        // Open and assign ticket.
        Sanctum::actingAs($admin);
        $this->postJson("/api/tickets/{$ticket->id}/open")->assertOk();
        $this->postJson("/api/office/tickets/{$ticket->id}/assign", [
            'staff_id' => $staff->id,
        ])->assertOk();

        // Client comments.
        Sanctum::actingAs($client);
        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'Update from client.',
        ])->assertOk();

        // Office admin should receive a notification.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'ticket.new_message',
            'ticket_id' => $ticket->id,
            'message_count' => 1,
        ]);
    }

    public function test_notification_includes_sender_info(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $admin = User::factory()->create(['role' => 'office_admin', 'status' => 'active']);
        $service = $this->createService();
        $admin->offices()->attach($service->office);
        $staff->offices()->attach($service->office);
        $ticket = $this->createTicket($client, $service);

        // Open and assign ticket.
        Sanctum::actingAs($admin);
        $this->postJson("/api/tickets/{$ticket->id}/open")->assertOk();
        $this->postJson("/api/office/tickets/{$ticket->id}/assign", [
            'staff_id' => $staff->id,
        ])->assertOk();

        Sanctum::actingAs($staff);
        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'Staff message.',
        ])->assertOk();

        $notification = Notification::where('user_id', $client->id)
            ->where('type', 'ticket.new_message')
            ->where('ticket_id', $ticket->id)
            ->first();

        $this->assertEquals($staff->name, $notification->data['sender_name']);
        $this->assertEquals($staff->role, $notification->data['sender_role']);
    }

    private function createService(): UniversityService
    {
        $office = Office::create([
            'name' => 'Registrar',
            'code' => 'REG',
            'description' => 'Registrar office.',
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
            'name' => 'Registrar Service',
            'description' => 'Service handled by Registrar.',
            'arta_classification' => 'simple',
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
            'status' => 'submitted',
        ]);
    }
}
