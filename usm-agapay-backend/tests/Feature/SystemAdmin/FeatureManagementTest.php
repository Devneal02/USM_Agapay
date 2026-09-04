<?php

namespace Tests\Feature\SystemAdmin;

use App\Domain\Auth\Models\User;
use Database\Seeders\FeatureSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * System-admin Feature Management endpoints.
 */
class FeatureManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(FeatureSeeder::class);
    }

    private function systemAdmin(): User
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        return $admin;
    }

    public function test_system_admin_can_list_the_feature_catalog(): void
    {
        Sanctum::actingAs($this->systemAdmin());

        $this->getJson('/api/admin/features')
            ->assertOk()
            ->assertJsonPath('data.0.key', 'dashboard')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'key', 'name', 'description', 'group', 'module', 'status',
                        'maintenance_message', 'permissions', 'order', 'latest_history',
                    ],
                ],
            ]);
    }

    public function test_catalog_contains_granular_sub_features_with_modules(): void
    {
        $features = \App\Domain\Feature\Models\Feature::query()
            ->pluck('module', 'key')
            ->all();

        foreach (['tickets-view', 'tickets-management', 'tickets-comments', 'faq-view', 'users-view', 'offices-view'] as $key) {
            $this->assertArrayHasKey($key, $features);
        }

        foreach (['tickets', 'faq', 'users', 'offices'] as $obsoleteKey) {
            $this->assertArrayNotHasKey($obsoleteKey, $features, "Obsolete monolithic feature [{$obsoleteKey}] should have been removed.");
        }

        $this->assertSame('Tickets', $features['tickets-view'] ?? null);
        $this->assertSame('Legal & Consent', $features['consent'] ?? null);
        $this->assertSame('Feature Management', $features['features'] ?? null);
    }

    public function test_system_admin_can_set_feature_status_and_records_history(): void
    {
        $admin = $this->systemAdmin();
        $admin->assignRole('system_admin');

        Sanctum::actingAs($admin);

        $this->putJson('/api/admin/features/tickets-view/status', [
            'status' => 'disabled',
            'note' => 'Planned removal',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'disabled');

        $this->assertDatabaseHas('feature_status_history', [
            'feature_id' => \App\Domain\Feature\Models\Feature::where('key', 'tickets-view')->value('id'),
            'status' => 'disabled',
            'note' => 'Planned removal',
            'actor_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'feature.status_changed',
            'entity_type' => 'Feature',
        ]);
    }

    public function test_system_admin_can_put_feature_under_maintenance_with_message(): void
    {
        Sanctum::actingAs($this->systemAdmin());

        $this->putJson('/api/admin/features/faq-view/status', [
            'status' => 'maintenance',
            'maintenance_message' => 'We are updating the FAQ. Please check back later.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'maintenance')
            ->assertJsonPath('data.maintenance_message', 'We are updating the FAQ. Please check back later.');
    }

    public function test_active_status_clears_maintenance_message(): void
    {
        Sanctum::actingAs($this->systemAdmin());

        $this->putJson('/api/admin/features/faq-view/status', [
            'status' => 'maintenance',
            'maintenance_message' => 'Updating…',
        ])->assertOk();

        $this->putJson('/api/admin/features/faq-view/status', [
            'status' => 'active',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.maintenance_message', null);
    }

    public function test_invalid_status_is_rejected(): void
    {
        Sanctum::actingAs($this->systemAdmin());

        $this->putJson('/api/admin/features/tickets-view/status', ['status' => 'banana'])
            ->assertUnprocessable();
    }

    public function test_feature_status_history_endpoint_returns_actor_and_note(): void
    {
        $admin = $this->systemAdmin();
        Sanctum::actingAs($admin);

        $this->putJson('/api/admin/features/tickets-view/status', ['status' => 'disabled', 'note' => 'Maintenance window'])->assertOk();

        $this->getJson('/api/admin/features/tickets-view/history')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'disabled')
            ->assertJsonPath('data.0.note', 'Maintenance window')
            ->assertJsonPath('data.0.actor.name', $admin->name);
    }

    public function test_user_without_features_manage_permission_is_rejected(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->assignRole('service_staff');

        Sanctum::actingAs($staff);

        $this->getJson('/api/admin/features')->assertForbidden();
        $this->putJson('/api/admin/features/tickets-view/status', ['status' => 'disabled'])->assertForbidden();
    }

    public function test_authenticated_any_role_can_read_the_catalog(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->assignRole('client');

        Sanctum::actingAs($client);

        $this->getJson('/api/features')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['key', 'name', 'group', 'status', 'maintenance_message'],
                ],
            ])
            ->assertJsonPath('data.0.status', 'active');
    }

    public function test_catalog_is_unavailable_to_guests(): void
    {
        $this->getJson('/api/features')->assertUnauthorized();
    }
}