<?php

namespace Tests\Feature\Catalog;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OfficeToolsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_me_returns_office_assignment_for_every_role(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Role::create(['name' => 'custom_office_user', 'guard_name' => 'web']);
        $office = Office::create(['name' => 'Registrar', 'code' => 'REG', 'active' => true]);
        foreach (['client', 'system_admin', 'custom_office_user'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            Sanctum::actingAs($user);
            $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('offices', []);
            $user->offices()->attach($office->id);
            $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('offices.0.id', $office->id);
        }
    }

    public function test_permitted_client_can_use_office_tools_with_or_without_membership(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $office = Office::create(['name' => 'Registrar', 'code' => 'REG', 'active' => true]);
        $user = User::factory()->create(['role' => 'client']);
        $user->givePermissionTo(['offices.schedule.view', 'offices.schedule.edit', 'office.staff.view', 'office.staff.add', 'office.staff.remove', 'office.services.view', 'office.services.create', 'office.services.edit']);
        Sanctum::actingAs($user);
        $staff = User::factory()->create(['role' => 'service_staff', 'status' => 'active']);
        foreach ([false, true] as $assigned) {
            if ($assigned) {
                $user->offices()->attach($office->id);
            }
            $this->getJson("/api/offices/{$office->id}/schedules")->assertOk();
            $this->putJson("/api/offices/{$office->id}/schedules", ['schedules' => [['day_of_week' => 1, 'is_closed' => false, 'open_time' => '08:00', 'close_time' => '17:00']]])->assertOk();
            $this->postJson("/api/offices/{$office->id}/staff", ['user_id' => $staff->id])->assertSuccessful();
            $this->getJson("/api/offices/{$office->id}/staff")->assertOk()->assertJsonFragment(['id' => $staff->id]);
            $this->deleteJson("/api/offices/{$office->id}/staff/{$staff->id}")->assertSuccessful();
            $id = $this->postJson('/api/services', ['office_id' => $office->id, 'name' => 'Test service', 'arta_classification' => 'simple'])->assertCreated()->json('data.id');
            $this->patchJson("/api/services/{$id}", ['active' => false])->assertOk();
            $this->getJson("/api/services?office_id={$office->id}&manage=1")->assertOk()->assertJsonFragment(['id' => $id, 'active' => false]);
        }
    }

    public function test_unassigned_system_admin_can_select_an_office_and_view_inactive_services(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $office = Office::create(['name' => 'Registrar', 'code' => 'REG', 'active' => true]);
        $service = Service::create(['office_id' => $office->id, 'name' => 'Inactive service', 'arta_classification' => 'simple', 'active' => false]);
        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));
        $this->getJson("/api/offices/{$office->id}/schedules")->assertOk();
        $this->getJson("/api/offices/{$office->id}/staff")->assertOk();
        $this->getJson("/api/services?office_id={$office->id}&manage=1")->assertOk()->assertJsonFragment(['id' => $service->id]);
    }

    public function test_membership_does_not_replace_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['role' => 'client']);
        $office = Office::create(['name' => 'Registrar', 'code' => 'REG', 'active' => true]);
        $user->offices()->attach($office->id);
        Sanctum::actingAs($user);
        $this->getJson("/api/offices/{$office->id}/schedules")->assertForbidden();
        $this->getJson("/api/offices/{$office->id}/staff")->assertForbidden();
        $this->getJson('/api/services?manage=1')->assertForbidden();
    }
}
