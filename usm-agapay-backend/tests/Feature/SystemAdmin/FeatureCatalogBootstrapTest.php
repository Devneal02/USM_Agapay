<?php

namespace Tests\Feature\SystemAdmin;

use App\Domain\Feature\Models\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureCatalogBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_populate_features_without_demo_seeders(): void
    {
        $this->assertDatabaseHas('features', ['key' => 'tickets-view', 'status' => 'active']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_bootstrap_preserves_existing_settings_and_history(): void
    {
        $feature = Feature::where('key', 'tickets-view')->firstOrFail();
        $feature->update(['status' => 'maintenance', 'maintenance_message' => 'Keep this message']);
        $history = $feature->history()->create(['status' => 'maintenance', 'note' => 'Keep this history']);
        $migration = require database_path('migrations/2026_09_28_000001_initialize_empty_feature_catalog.php');
        $migration->up();
        $this->assertSame('maintenance', $feature->fresh()->status);
        $this->assertSame('Keep this message', $feature->fresh()->maintenance_message);
        $this->assertDatabaseHas('feature_status_history', ['id' => $history->id, 'note' => 'Keep this history']);
    }
}
