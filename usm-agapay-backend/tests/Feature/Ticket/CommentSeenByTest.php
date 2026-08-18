<?php

namespace Tests\Feature\Ticket;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests for per-user "seen by" read receipts on ticket comments.
 */
class CommentSeenByTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_sender_can_list_who_has_read_their_comment(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $ticket->assignment()->create([
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $comment = $ticket->comments()->create([
            'user_id' => $staff->id,
            'body' => 'Kindly verify your enrollment record.',
        ]);

        // The client reads the discussion → a read record is created.
        Sanctum::actingAs($client);
        $this->getJson("/api/tickets/{$ticket->id}/comments")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertDatabaseHas('ticket_comment_reads', [
            'ticket_comment_id' => $comment->id,
            'user_id' => $client->id,
        ]);

        // The sender (staff) can now list who has seen the comment.
        Sanctum::actingAs($staff);
        $response = $this->getJson("/api/tickets/{$ticket->id}/comments/{$comment->id}/seen-by")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $client->id)
            ->assertJsonPath('data.0.name', $client->name);

        $this->assertNotNull($response->json('data.0.read_at'));
    }

    public function test_authors_are_never_recorded_as_readers_of_their_own_comment(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $comment = $ticket->comments()->create([
            'user_id' => $client->id,
            'body' => 'My own message.',
        ]);

        Sanctum::actingAs($client);
        $this->getJson("/api/tickets/{$ticket->id}/comments")
            ->assertOk();

        $this->assertDatabaseMissing('ticket_comment_reads', [
            'ticket_comment_id' => $comment->id,
            'user_id' => $client->id,
        ]);

        $this->getJson("/api/tickets/{$ticket->id}/comments/{$comment->id}/seen-by")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_repeated_reads_refresh_a_single_read_record_per_user(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $ticket->assignment()->create([
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $comment = $ticket->comments()->create([
            'user_id' => $staff->id,
            'body' => 'Please confirm.',
        ]);

        Sanctum::actingAs($client);

        // Read once through the list endpoint, then again through mark-seen.
        $this->getJson("/api/tickets/{$ticket->id}/comments")->assertOk();
        $response = $this->postJson("/api/tickets/{$ticket->id}/comments/{$comment->id}/seen")
            ->assertOk();

        $this->assertNotNull($response->json('seen_at'));

        $this->assertDatabaseCount('ticket_comment_reads', 1);
        $this->assertDatabaseHas('ticket_comment_reads', [
            'ticket_comment_id' => $comment->id,
            'user_id' => $client->id,
        ]);
    }

    public function test_non_participant_cannot_read_seen_by_list(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $comment = $ticket->comments()->create([
            'user_id' => $client->id,
            'body' => 'A message.',
        ]);

        $stranger = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($stranger);

        $this->getJson("/api/tickets/{$ticket->id}/comments/{$comment->id}/seen-by")
            ->assertNotFound();
    }

    public function test_system_admin_is_excluded_from_seen_by_list(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $ticket->assignment()->create([
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $comment = $ticket->comments()->create([
            'user_id' => $staff->id,
            'body' => 'Report request.',
        ]);

        // Both client and system admin read the discussion.
        Sanctum::actingAs($client);
        $this->getJson("/api/tickets/{$ticket->id}/comments")->assertOk();

        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);
        $this->getJson("/api/tickets/{$ticket->id}/comments")->assertOk();

        // The read record exists in the DB.
        $this->assertDatabaseHas('ticket_comment_reads', [
            'ticket_comment_id' => $comment->id,
            'user_id' => $admin->id,
        ]);

        // But the seen-by list only shows the client, not the system admin.
        Sanctum::actingAs($staff);
        $this->getJson("/api/tickets/{$ticket->id}/comments/{$comment->id}/seen-by")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $client->id);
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
