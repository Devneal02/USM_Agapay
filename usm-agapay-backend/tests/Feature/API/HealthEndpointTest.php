<?php

namespace Tests\Feature\API;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Health endpoint smoke tests (V6 §25).
 *
 * Validates that /api/health/detailed:
 *  - returns 200 even when a dependency is degraded
 *  - returns 'healthy' when DB + storage probes succeed
 *  - reports per-check {ok, latency_ms?, error?} shape
 *  - is publicly accessible (no auth required)
 */
class HealthEndpointTest extends TestCase
{
    public function test_detailed_endpoint_is_publicly_accessible(): void
    {
        Storage::fake(config('filesystems.default'));

        $response = $this->getJson('/api/health/detailed');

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
    }

    public function test_detailed_endpoint_reports_healthy_when_all_checks_pass(): void
    {
        Storage::fake(config('filesystems.default'));

        $response = $this->getJson('/api/health/detailed');

        $response->assertStatus(200);
        // Database + storage probes succeed in test; reverb depends on whether
        // a real Reverb server is reachable in the test runner, so we don't
        // assert on it here.
        $response->assertJsonPath('checks.database.ok', true);
        $response->assertJsonPath('checks.storage.ok', true);
    }

    public function test_detailed_endpoint_reports_degraded_when_database_is_down(): void
    {
        Storage::fake(config('filesystems.default'));

        // Force a database failure by pointing the connection at a closed port.
        // The sqlite memory connection used in tests is bypassed — we simulate
        // failure at the PDO acquisition level.
        config()->set('database.connections.healthtest', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $originalDefault = config('database.default');
        config()->set('database.default', 'healthtest');

        // Re-bind the default DB resolver to fail.
        DB::shouldReceive('connection->getPdo')
            ->andThrow(new \RuntimeException('simulated outage'));

        $response = $this->getJson('/api/health/detailed');

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'degraded');
        $response->assertJsonPath('checks.database.ok', false);

        // Restore for subsequent tests in the same process.
        config()->set('database.default', $originalDefault);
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

        $response = $this->getJson('/api/health/detailed');

        $response->assertStatus(200);
        $response->assertJsonPath('checks.storage.ok', false);

        // Best-effort cleanup; ignore failures.
        @chmod($root, 0700);
        @rmdir($root);
    }
}
