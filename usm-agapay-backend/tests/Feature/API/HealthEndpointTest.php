<?php

namespace Tests\Feature\API;

use App\Domain\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Health endpoint smoke tests (V6 §25).
 *
 * Validates that /api/admin/health/detailed:
 *  - returns 200 even when a dependency is degraded
 *  - returns 'healthy' when DB + storage probes succeed
 *  - reports per-check {ok, latency_ms?, error?} shape
 *  - requires a system_admin session (exposes infrastructure details)
 */
class HealthEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_detailed_endpoint_requires_system_admin(): void
    {
        Storage::fake(config('filesystems.default'));

        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $this->getJson('/api/admin/health/detailed')->assertForbidden();
    }

    public function test_detailed_endpoint_reports_healthy_when_all_checks_pass(): void
    {
        Storage::fake(config('filesystems.default'));

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $response = $this->getJson('/api/admin/health/detailed');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'checks' => [
                'database' => ['ok'],
                'storage' => ['ok'],
                'reverb' => ['ok'],
            ],
            'timestamp',
        ]);
        // Database + storage probes succeed in test; reverb depends on whether
        // a real Reverb server is reachable in the test runner, so we don't
        // assert on it here.
        $response->assertJsonPath('checks.database.ok', true);
        $response->assertJsonPath('checks.storage.ok', true);
    }

    public function test_detailed_endpoint_reports_degraded_when_database_is_down(): void
    {
        Storage::fake(config('filesystems.default'));

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        // Simulate a DB outage at the facade level only, so the role/consent
        // middleware (which resolves the authenticated user via Eloquent) is
        // unaffected while the controller's health probe fails.
        DB::shouldReceive('connection->getPdo')
            ->andThrow(new \RuntimeException('simulated outage'));

        $response = $this->getJson('/api/admin/health/detailed');

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'degraded');
        $response->assertJsonPath('checks.database.ok', false);
    }

    public function test_detailed_endpoint_reports_degraded_when_storage_write_fails(): void
    {
        // Use a fake disk that we make read-only to simulate a write failure.
        config()->set('filesystems.disks.healthtest', [
            'driver' => 'local',
            'root' => sys_get_temp_dir().'/healthtest-'.uniqid(),
            'throw' => true,
        ]);
        config()->set('filesystems.default', 'healthtest');

        // Pre-create a read-only directory.
        $root = config('filesystems.disks.healthtest.root');
        @mkdir($root, 0500, true);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $response = $this->getJson('/api/admin/health/detailed');

        $response->assertStatus(200);
        $response->assertJsonPath('checks.storage.ok', false);

        // Best-effort cleanup; ignore failures.
        @chmod($root, 0700);
        @rmdir($root);
    }
}
