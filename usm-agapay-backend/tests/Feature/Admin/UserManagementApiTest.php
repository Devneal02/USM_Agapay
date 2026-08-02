<?php

namespace Tests\Feature\Admin;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementApiTest extends TestCase
{
    use RefreshDatabase;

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

        $this->getJson('/api/admin/users?role=service_staff&search=Maria')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $staff->id);

        $this->getJson("/api/admin/users/{$client->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $client->id);

        $this->patchJson("/api/admin/users/{$client->id}/status", [
            'status' => 'warning',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'warning');

        $this->putJson("/api/admin/users/{$client->id}/role", [
            'role' => 'service_staff',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'service_staff');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.status_changed',
            'entity_type' => 'User',
            'entity_id' => (string) $client->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.role_changed',
            'entity_type' => 'User',
            'entity_id' => (string) $client->id,
        ]);
    }

    public function test_non_system_admin_cannot_access_user_management(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'office_admin']));

        $this->getJson('/api/admin/users')
            ->assertForbidden();
    }

    public function test_office_admin_can_manage_service_staff_only_for_assigned_office(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $otherOffice = $this->createOffice('ICT Office', 'ICT');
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

        $this->postJson("/api/offices/{$otherOffice->id}/staff", [
            'user_id' => $staff->id,
        ])->assertForbidden();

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
