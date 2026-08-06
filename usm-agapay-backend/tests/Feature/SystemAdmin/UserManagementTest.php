<?php

namespace Tests\Feature\SystemAdmin;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests for the system-admin user management endpoints
 * registered under /api/admin/users.
 */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Roles/permissions must exist so the UserObserver can auto-sync the
        // Spatie role and the `permission:` route middleware can pass.
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_list_users_with_filters(): void
    {
        $serviceStaff = User::factory()->create([
            'role' => 'service_staff',
            'status' => 'active',
            'name' => 'Maria Staff',
        ]);
        User::factory()->create([
            'role' => 'client',
            'status' => 'warning',
            'name' => 'Juan Client',
        ]);
        User::factory()->create([
            'role' => 'client',
            'status' => 'active',
            'name' => 'Pedro Client',
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        // Filter by role=service_staff — only Maria
        $this->getJson('/api/admin/users?role=service_staff')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $serviceStaff->id);

        // Filter by status=warning — only Juan
        $this->getJson('/api/admin/users?status=warning')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Juan Client');

        // Search by name — only Maria
        $this->getJson('/api/admin/users?search=Maria')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $serviceStaff->id);

        // Combined: role=client + status=warning — only Juan
        $this->getJson('/api/admin/users?role=client&status=warning')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Juan Client');
    }

    public function test_admin_can_show_a_user(): void
    {
        $user = User::factory()->create(['role' => 'client', 'status' => 'active']);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->getJson("/api/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_admin_can_change_user_status_and_audit_log_written(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $target = User::factory()->create([
            'role' => 'client',
            'status' => 'active',
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/users/{$target->id}/status", [
            'status' => 'suspended',
            'reason' => 'Repeated no-show for scheduled appointments.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'status' => 'suspended',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user.status_changed',
            'entity_type' => 'User',
            'entity_id' => (string) $target->id,
        ]);

        // payload is JSON in DB; use raw query to verify contents
        $log = \App\Domain\Audit\Models\AuditLog::query()
            ->where('actor_id', $admin->id)
            ->where('action', 'user.status_changed')
            ->where('entity_id', (string) $target->id)
            ->first();
        $this->assertNotNull($log);
        $this->assertSame('active', $log->payload['from'] ?? null);
        $this->assertSame('suspended', $log->payload['to'] ?? null);
        $this->assertSame('Repeated no-show for scheduled appointments.', $log->payload['reason'] ?? null);
    }

    public function test_admin_cannot_change_their_own_status_to_non_active(): void
    {
        $admin = User::factory()->create([
            'role' => 'system_admin',
            'status' => 'active',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->patchJson("/api/admin/users/{$admin->id}/status", [
            'status' => 'suspended',
        ]);

        $response->assertStatus(409);
        $this->assertStringContainsString('own account', (string) $response->json('message'));
    }

    public function test_status_change_with_no_change_is_a_noop(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $target = User::factory()->create([
            'role' => 'client',
            'status' => 'active',
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/users/{$target->id}/status", [
            'status' => 'active',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'user.status_changed',
            'entity_id' => (string) $target->id,
        ]);
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $target = User::factory()->create(['role' => 'client', 'status' => 'active']);

        Sanctum::actingAs(User::factory()->create(['role' => 'office_admin']));

        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson("/api/admin/users/{$target->id}")->assertForbidden();
        $this->patchJson("/api/admin/users/{$target->id}/status", [
            'status' => 'suspended',
        ])->assertForbidden();
    }
}
