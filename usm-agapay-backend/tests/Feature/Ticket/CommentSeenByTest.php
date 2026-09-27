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

    public function test_reading_new_discussion_messages_preserves_author_name_and_avatar(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $author = User::factory()->create([
            'role' => 'service_staff',
            'name' => 'Discussion Author',
            'google_avatar_url' => 'https://lh3.googleusercontent.com/test-avatar',
        ]);
        $ticket = $this->createTicket($client, $this->createService());
        $comment = $ticket->comments()->create(['user_id' => $author->id, 'body' => 'A new message']);
        Sanctum::actingAs($client);

        // First load (including a realtime refetch) marks the message seen.
        // Both it and subsequent loads must retain the same author payload.
        for ($read = 0; $read < 2; $read++) {
            $response = $this->getJson("/api/tickets/{$ticket->id}")->assertOk()
                ->assertJsonPath('data.comments.0.user.id', $author->id)
                ->assertJsonPath('data.comments.0.user.name', 'Discussion Author')
                ->assertJsonPath('data.comments.0.user.avatar_url', $author->avatarUrl());
            $this->assertNotNull($response->json('data.comments.0.seen_at'));
        }
        $this->assertNotNull($comment->fresh()->seen_at);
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

        // Neither the client nor the system admin has read yet.
        $this->assertNull($comment->fresh()->seen_at);

        // System admin reads the discussion; nothing is recorded because
        // oversight reads must not mark messages as seen.
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);
        $this->getJson("/api/tickets/{$ticket->id}/comments")->assertOk();

        $this->assertNull($comment->fresh()->seen_at);
        $this->assertDatabaseMissing('ticket_comment_reads', [
            'ticket_comment_id' => $comment->id,
            'user_id' => $admin->id,
        ]);

        // The seen-by list is empty until a real participant reads.
        Sanctum::actingAs($staff);
        $this->getJson("/api/tickets/{$ticket->id}/comments/{$comment->id}/seen-by")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // A client reading the message marks it seen and records a read.
        Sanctum::actingAs($client);
        $this->getJson("/api/tickets/{$ticket->id}/comments")->assertOk();

        $this->assertNotNull($comment->fresh()->seen_at);
        $this->assertDatabaseHas('ticket_comment_reads', [
            'ticket_comment_id' => $comment->id,
            'user_id' => $client->id,
        ]);

        // The seen-by list only shows the client, not the system admin.
        Sanctum::actingAs($staff);
        $this->getJson("/api/tickets/{$ticket->id}/comments/{$comment->id}/seen-by")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $client->id);
    }

    public function test_system_admin_mark_seen_endpoint_does_not_mark_comment_seen(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $comment = $ticket->comments()->create([
            'user_id' => $client->id,
            'body' => 'Please respond.',
        ]);

        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->postJson("/api/tickets/{$ticket->id}/comments/{$comment->id}/seen")
            ->assertOk();

        $this->assertNull($comment->fresh()->seen_at);
        $this->assertNull($comment->fresh()->delivered_at);
        $this->assertDatabaseMissing('ticket_comment_reads', [
            'ticket_comment_id' => $comment->id,
            'user_id' => $admin->id,
        ]);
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
