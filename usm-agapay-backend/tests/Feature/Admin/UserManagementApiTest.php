<?php

namespace Tests\Feature\Admin;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Roles/permissions must exist so the UserObserver auto-syncs the
        // Spatie role and the `permission:` route middleware can pass.
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_system_admin_can_list_filter_show_and_update_users(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $staff = User::factory()->create([
            'role' => 'service_staff',
            'status' => 'active',
            'name' => 'Maria Staff',
        ]);
        $client = User::factory()->create([
            'role' => 'client',
            'status' => 'active',
            'name' => 'Client User',
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->getJson('/api/users?role=service_staff&search=Maria')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $staff->id);

        $this->getJson("/api/users/{$client->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $client->id);

        // Role changes are a separate permissioned action (roles.assign_role)
        // gated under the /api/admin/users/{id}/role endpoint, not the profile PATCH.
        $this->putJson("/api/admin/users/{$client->id}/role", [
            'role' => 'service_staff',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'service_staff');

        $this->patchJson("/api/users/{$client->id}", [
            'status' => 'suspended',
            'office_ids' => [$office->id],
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'service_staff')
            ->assertJsonPath('data.status', 'suspended')
            ->assertJsonPath('data.offices.0.id', $office->id);

        $this->assertDatabaseHas('office_staff', [
            'office_id' => $office->id,
            'user_id' => $client->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.updated',
            'entity_type' => 'User',
            'entity_id' => (string) $client->id,
        ]);
    }

    public function test_non_system_admin_cannot_access_user_management(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'office_admin']));

        $this->getJson('/api/users')
            ->assertForbidden();
    }

    public function test_office_admin_can_manage_service_staff_for_any_office_by_permission(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $otherOffice = $this->createOffice('Other Office', 'OTH');
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($office);
        $staff = User::factory()->create(['role' => 'service_staff', 'status' => 'active']);
        $client = User::factory()->create(['role' => 'client', 'status' => 'active']);

        Sanctum::actingAs($officeAdmin);

        $this->postJson("/api/offices/{$office->id}/staff", [
            'user_id' => $staff->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.0.id', $staff->id)
            ->assertJsonPath('data.0.offices.0.id', $office->id);

        $this->getJson("/api/offices/{$office->id}/staff")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $staff->id);

        $this->postJson("/api/offices/{$office->id}/staff", [
            'user_id' => $client->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        // Access is permission-page-only (office_admin holds office.staff.add),
        // so staff may be added to any office, not just the assigned one.
        $this->postJson("/api/offices/{$otherOffice->id}/staff", [
            'user_id' => $staff->id,
        ])->assertCreated();

        $this->deleteJson("/api/offices/{$office->id}/staff/{$staff->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('office_staff', [
            'office_id' => $office->id,
            'user_id' => $staff->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $officeAdmin->id,
            'action' => 'staff.removed',
            'entity_type' => 'Office',
            'entity_id' => (string) $office->id,
        ]);
    }

    public function test_system_admin_can_disable_and_warn_user_via_profile_patch(): void
    {
        $client = User::factory()->create([
            'role' => 'client',
            'status' => 'active',
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->patchJson("/api/users/{$client->id}", [
            'status' => 'disabled',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'disabled');

        $this->assertDatabaseHas('users', [
            'id' => $client->id,
            'status' => 'disabled',
        ]);

        $this->patchJson("/api/users/{$client->id}", [
            'status' => 'warning',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'warning');
    }

    public function test_system_admin_cannot_restrict_own_account_via_profile_patch(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin', 'status' => 'active']);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/users/{$admin->id}", [
            'status' => 'disabled',
        ])
            ->assertStatus(409);
    }

    private function createOffice(string $name, string $code): Office
    {
        return Office::create([
            'name' => $name,
            'code' => $code,
            'description' => "{$name} description.",
            'active' => true,
        ]);
    }
}
