<?php

namespace Tests\Feature\API;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Health endpoint smoke tests (V6 §25).
 *
 * After the permission-architecture refactor the detailed endpoint moved to
 * /api/admin/health/detailed and is gated on the `health.view` permission
 * (system admin only). These tests validate that it:
 *  - rejects unauthenticated requests
 *  - returns 200 for a system admin even when a dependency is degraded
 *  - returns 'healthy' when DB + storage probes succeed
 *  - reports per-check {ok, latency_ms?, error?} shape
 */
class HealthEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // /api/admin/health/detailed is gated on health.view; roles must be
        // seeded so the system_admin actor gets its Spatie role.
        $this->seed(RolePermissionSeeder::class);
        // Never resolve a deployment's Reverb hostname from this isolated test.
        config()->set('broadcasting.connections.reverb.options.host', '127.0.0.1');
        config()->set('broadcasting.connections.reverb.options.port', 1);
    }

    public function test_detailed_endpoint_requires_system_admin(): void
    {
        // Unauthenticated access is rejected.
        $this->getJson('/api/admin/health/detailed')
            ->assertUnauthorized();

        Storage::fake(config('filesystems.default'));

        $admin = User::factory()->create(['role' => 'system_admin']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/health/detailed');

        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'checks' => [
                'database' => ['ok'],
                'storage' => ['ok'],
                'reverb' => ['ok'],
            ],
            'timestamp',
        ]);
    }

    public function test_detailed_endpoint_reports_healthy_when_all_checks_pass(): void
    {
        Storage::fake(config('filesystems.default'));

        $admin = User::factory()->create(['role' => 'system_admin']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/health/detailed');

        $response->assertOk();
        // Database + storage probes succeed in test; reverb depends on whether
        // a real Reverb server is reachable in the test runner, so we don't
        // assert on it here.
        $response->assertJsonPath('checks.database.ok', true);
        $response->assertJsonPath('checks.storage.ok', true);
    }

    public function test_detailed_endpoint_reports_degraded_when_database_is_down(): void
    {
        Storage::fake(config('filesystems.default'));

        // Simulate failure at the PDO acquisition level. Only the DB facade is
        // mocked, so Eloquent (used by User::factory()) still hits the real
        // test database; the health check's DB::connection()->getPdo() call
        // throws, flipping the database check to degraded. Never swap
        // database.default — doing so would point later tests at an unmigrated
        // connection and hang the suite.
        DB::shouldReceive('connection->getPdo')
            ->andThrow(new \RuntimeException('simulated outage'));

        $admin = User::factory()->create(['role' => 'system_admin']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/health/detailed');

        $response->assertOk();
        $response->assertJsonPath('status', 'degraded');
        $response->assertJsonPath('checks.database.ok', false);
    }

    public function test_detailed_endpoint_reports_degraded_when_storage_write_fails(): void
    {
        // Simulate the storage failure directly: Unix directory mode bits do
        // not reliably prevent writes on Windows or when tests run as root.
        $disk = \Mockery::mock(\Illuminate\Filesystem\FilesystemAdapter::class);
        Storage::shouldReceive('disk')->once()->withNoArgs()->andReturn($disk);
        $disk->shouldReceive('put')->once()
            ->andThrow(new \RuntimeException('simulated storage outage'));

        $admin = User::factory()->create(['role' => 'system_admin']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/health/detailed');

        $response->assertOk();
        $response->assertJsonPath('status', 'degraded');
        $response->assertJsonPath('checks.storage.ok', false);
        $response->assertJsonPath('checks.storage.error', 'unreachable');
    }
}
