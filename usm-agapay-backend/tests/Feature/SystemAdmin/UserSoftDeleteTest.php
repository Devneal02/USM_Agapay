<?php

namespace Tests\Feature\SystemAdmin;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketComment;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Soft-delete behavior for the system-admin user deletion endpoint
 * (DELETE /api/admin/users/{user}).
 *
 * Deleting a user must keep the row (so historical FK references remain),
 * hide the account from listings, block authentication, and revoke both
 * the user's own sessions and any impersonation sessions that involve them.
 */
class UserSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Roles/permissions must exist so the UserObserver auto-syncs the
        // Spatie role and the `permission:` route middleware can pass.
        $this->seed(RolePermissionSeeder::class);
    }

    private function systemAdmin(): User
    {
        return User::factory()->create(['role' => 'system_admin', 'status' => 'active']);
    }

    public function test_system_admin_can_soft_delete_a_user(): void
    {
        $admin = $this->systemAdmin();
        $target = User::factory()->create([
            'role' => 'client',
            'status' => 'active',
            'email' => 'history@example.com',
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/admin/users/{$target->id}")
            ->assertOk()
            ->assertJsonPath('message', 'User deleted successfully.');

        // Soft delete: the row is retained with deleted_at set.
        $this->assertSoftDeleted('users', ['id' => $target->id]);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'email' => 'history@example.com']);

        // Audit trail unchanged from the hard-delete path.
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user.deleted',
            'entity_type' => 'User',
            'entity_id' => (string) $target->id,
        ]);
    }

    public function test_deleted_user_is_excluded_from_listing_and_management_endpoints(): void
    {
        $admin = $this->systemAdmin();
        $target = User::factory()->create(['role' => 'client', 'status' => 'active']);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/admin/users/{$target->id}")->assertOk();

        // The global soft-delete scope hides the account from the listing.
        $this->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Route-model binding resolves against non-trashed users only.
        $this->getJson("/api/admin/users/{$target->id}")->assertNotFound();
        $this->patchJson("/api/admin/users/{$target->id}/status", [
            'status' => 'suspended',
        ])->assertNotFound();
        $this->putJson("/api/admin/users/{$target->id}/role", [
            'role' => 'client',
        ])->assertNotFound();
        $this->postJson("/api/admin/users/{$target->id}/impersonate")->assertNotFound();
    }

    public function test_deleted_user_cannot_authenticate_with_existing_token(): void
    {
        $admin = $this->systemAdmin();
        $adminToken = $admin->createToken('agapay-spa')->plainTextToken;

        $target = User::factory()->create(['role' => 'client', 'status' => 'active']);
        $survivor = User::factory()->create(['role' => 'client', 'status' => 'active']);

        $targetToken = $target->createToken('agapay-spa')->plainTextToken;
        $survivorToken = $survivor->createToken('agapay-spa')->plainTextToken;

        // Delete with a real bearer token (avoids Sanctum::actingAs leaking a
        // default authenticated user into the token-failure assertions).
        $this->withToken($adminToken)
            ->deleteJson("/api/admin/users/{$target->id}")
            ->assertOk();

        // The user's sessions are revoked when the account is deleted.
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id]);

        // Clear the auth guard's cached user so the next request re-resolves
        // its identity from the provided bearer token alone.
        $this->app['auth']->forgetGuards();

        // The deleted user's own previously-valid token is now rejected: the
        // token row was revoked, and even a surviving row would fail because
        // the SoftDeletes global scope makes Sanctum's morphTo resolve null.
        $response = $this->withToken($targetToken)->getJson('/api/auth/me');
        $this->assertSame(401, $response->getStatusCode(), $response->content());

        $this->app['auth']->forgetGuards();

        // A token held by a non-deleted user is unaffected by the deletion.
        $this->withToken($survivorToken)->getJson('/api/auth/me')->assertOk();
    }

    public function test_deleting_user_ends_their_sessions_and_impersonation_sessions(): void
    {
        $admin = $this->systemAdmin();
        $target = User::factory()->create(['role' => 'client', 'status' => 'active']);
        $impersonated = User::factory()->create(['role' => 'client', 'status' => 'active']);

        // Sessions issued to the deleted user.
        $target->createToken('agapay-spa')->plainTextToken;
        $impersonationIn = $target->createToken('impersonation:'.$admin->id)->plainTextToken;

        // Impersonation session the deleted user themselves issued over someone.
        $impersonationOut = $impersonated->createToken('impersonation:'.$target->id)->plainTextToken;

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/admin/users/{$target->id}")->assertOk();

        // All tokens owned by the deleted user are revoked.
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id]);

        // Impersonation sessions started BY the deleted user are revoked too,
        // so the impersonated account is not left in a broken half-session.
        $this->assertDatabaseMissing('personal_access_tokens', [
            'name' => 'impersonation:'.$target->id,
            'tokenable_id' => $impersonated->id,
        ]);
    }

    public function test_user_cannot_delete_own_account(): void
    {
        $admin = $this->systemAdmin();

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/admin/users/{$admin->id}")->assertStatus(409);

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertNull($admin->fresh()->deleted_at);
    }

    public function test_system_admin_can_delete_another_admin_when_an_admin_remains(): void
    {
        $actor = $this->systemAdmin();
        $otherAdmin = $this->systemAdmin();

        Sanctum::actingAs($actor);

        $this->deleteJson("/api/admin/users/{$otherAdmin->id}")->assertOk();
        $this->assertSoftDeleted('users', ['id' => $otherAdmin->id]);

        // PreserveSystemAdmin is satisfied: at least one active/warning
        // admin remains (the SoftDeletes scope excludes the trashed one).
        $this->assertTrue(User::role('system_admin', 'web')
            ->whereIn('status', ['active', 'warning'])
            ->exists());
    }

    public function test_historical_records_remain_and_keep_attribution(): void
    {
        $admin = $this->systemAdmin();
        $client = User::factory()->create([
            'role' => 'client',
            'status' => 'active',
            'name' => 'Historic Client',
        ]);

        $office = Office::create([
            'name' => 'Registrar',
            'code' => 'REG',
            'description' => 'Registrar office.',
            'active' => true,
        ]);
        $service = Service::create([
            'office_id' => $office->id,
            'name' => 'Certificate Issuance',
            'description' => 'Issues official certificates.',
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'active' => true,
        ]);
        $ticket = Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $office->id,
            'service_id' => $service->id,
            'origin_office_id' => $office->id,
            'current_office_id' => $office->id,
            'title' => 'Request official copy',
            'description' => 'Needed for records.',
            'status' => 'closed',
        ]);
        $comment = TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $client->id,
            'body' => 'Following up on this request.',
        ]);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/admin/users/{$client->id}")->assertOk();

        // The FK-bearing historical rows are untouched — no cascade purge.
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'client_id' => $client->id]);
        $this->assertDatabaseHas('ticket_comments', ['id' => $comment->id, 'user_id' => $client->id]);

        // Default scope no longer resolves the author...
        $this->assertNull($comment->fresh()->user);

        // ...but withTrashed() keeps the historical attribution by name.
        $attributed = TicketComment::with(['user' => fn ($q) => $q->withTrashed()])
            ->findOrFail($comment->id);
        $this->assertSame('Historic Client', $attributed->user->name);
    }
}