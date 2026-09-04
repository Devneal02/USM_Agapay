<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Feature\Models\Feature;
use Database\Seeders\FeatureSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Runtime enforcement of the feature catalog via the EnsureFeatureEnabled
 * middleware (V6 §Feature Management).
 */
class FeatureEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(FeatureSeeder::class);
    }

    private function officeAdmin(): User
    {
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->assignRole('office_admin');

        return $officeAdmin;
    }

    private function setStatus(string $featureKey, string $status, ?string $message = null): void
    {
        $feature = Feature::where('key', $featureKey)->first();
        $feature->status = $status;
        $feature->maintenance_message = $message;
        $feature->save();
    }

    public function test_disabled_feature_blocks_api_access(): void
    {
        $this->setStatus('tickets-view', 'disabled');
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/tickets')
            ->assertStatus(403)
            ->assertJsonPath('code', 'feature_disabled')
            ->assertJsonPath('feature', 'tickets-view');
    }

    public function test_feature_under_maintenance_returns_service_unavailable_with_message(): void
    {
        $this->setStatus('tickets-view', 'maintenance', 'Tickets are down for an update.');
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/tickets')
            ->assertStatus(503)
            ->assertJsonPath('code', 'feature_maintenance')
            ->assertJsonPath('feature', 'tickets-view')
            ->assertJsonPath('message', 'Tickets are down for an update.');
    }

    public function test_active_feature_allows_access(): void
    {
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/tickets')->assertOk();
    }

    public function test_unrelated_feature_status_does_not_block(): void
    {
        // FAQ disabled should not affect the tickets module.
        $this->setStatus('faq-view', 'disabled');
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/tickets')->assertOk();
    }

    public function test_system_admin_bypasses_feature_enforcement(): void
    {
        $this->setStatus('tickets-view', 'disabled');

        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/tickets')->assertOk();
    }

    public function test_unequipped_permission_route_is_not_blocked(): void
    {
        // When a feature is disabled, routes that carry no `permission:`
        // middleware (e.g. the catalog itself) must remain reachable.
        $this->setStatus('tickets-view', 'disabled');
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/features')->assertOk();
    }

    public function test_re_enabling_a_feature_restores_access(): void
    {
        $this->setStatus('tickets-view', 'disabled');
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/tickets')->assertStatus(403);

        $this->setStatus('tickets-view', 'active');

        $this->getJson('/api/tickets')->assertOk();
    }
}