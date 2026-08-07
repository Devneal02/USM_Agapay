<?php

namespace Tests\Feature\SystemAdmin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests for the system-admin audit log filter extensions
 * (from_date, to_date) on GET /api/audit.
 */
class AuditLogFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // GET /api/audit is gated on audit.view; roles must be seeded so the
        // UserObserver can sync the Spatie role.
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_audit_log_filters_by_actor_action_and_date_range(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $otherAdmin = User::factory()->create(['role' => 'system_admin']);

        $this->createAuditLog(
            actorId: $admin->id,
            action: 'user.updated',
            createdAt: Carbon::parse('2025-01-15 10:00:00'),
        );
        $recentLog = $this->createAuditLog(
            actorId: $admin->id,
            action: 'user.status_changed',
            createdAt: Carbon::parse('2025-03-15 10:00:00'),
        );
        $otherActorLog = $this->createAuditLog(
            actorId: $otherAdmin->id,
            action: 'user.status_changed',
            createdAt: Carbon::parse('2025-03-15 11:00:00'),
        );
        $this->createAuditLog(
            actorId: $admin->id,
            action: 'user.updated',
            createdAt: Carbon::parse('2025-12-15 10:00:00'),
        );

        Sanctum::actingAs($admin);

        // Filter by actor_id only — admin authored three of four logs
        $this->getJson("/api/audit?actor_id={$admin->id}")
            ->assertOk()
            ->assertJsonCount(3, 'data');

        // Filter by action only — two status_changed logs
        $this->getJson('/api/audit?action=user.status_changed')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.action', 'user.status_changed')
            ->assertJsonPath('data.1.action', 'user.status_changed');

        // Filter by date range (2025-02-01..2025-04-01) — only March entries
        $this->getJson('/api/audit?from_date=2025-02-01&to_date=2025-04-01')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Combine filters: actor + action + from_date — only recentLog
        $this->getJson("/api/audit?actor_id={$admin->id}&action=user.status_changed&from_date=2025-02-01")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'user.status_changed')
            ->assertJsonPath('data.0.actor.id', $admin->id);
    }

    public function test_invalid_date_filter_returns_validation_error(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->getJson('/api/audit?from_date=not-a-date')
            ->assertStatus(422)
            ->assertJsonValidationErrors('from_date');
    }

    public function test_non_admin_cannot_access_audit_log(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'office_admin']));

        $this->getJson('/api/audit?from_date=2025-01-01')
            ->assertForbidden();
    }

    private function createAuditLog(int $actorId, string $action, Carbon $createdAt): AuditLog
    {
        return AuditLog::create([
            'id' => (string) Str::uuid(),
            'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => 'User',
            'entity_id' => (string) User::factory()->create()->id,
            'payload' => ['context' => 'test'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'created_at' => $createdAt,
        ]);
    }
}
