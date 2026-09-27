<?php

namespace Tests\Feature\SystemAdmin;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests for the impersonation feature
 * (V6 §18.7 — start/stop impersonation endpoints).
 */
class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_bearer_session_identifies_impersonation_and_restores_admin(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $admin = User::factory()->create(['role' => 'system_admin']);
        $target = User::factory()->create(['role' => 'client']);
        $adminToken = $admin->createToken('admin-session')->plainTextToken;
        $token = $this->withToken($adminToken)->postJson("/api/admin/users/{$target->id}/impersonate")
            ->assertOk()->json('token');

        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertOk()
            ->assertJsonPath('id', $target->id)->assertJsonPath('impersonator.id', $admin->id);
        $this->withToken($token)->postJson('/api/auth/impersonation/stop')->assertOk();

        Auth::forgetGuards();
        $this->withToken($adminToken)->getJson('/api/auth/me')->assertOk()
            ->assertJsonPath('id', $admin->id)->assertJsonPath('impersonator', null);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_start_impersonation(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        $target = User::factory()->create(['role' => 'service_staff']);
        $target->assignRole('service_staff');

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/users/{$target->id}/impersonate")
            ->assertOk()
            ->assertJsonPath('user.id', $target->id)
            ->assertJsonPath('user.email', $target->email)
            ->assertJsonPath('impersonator.id', $admin->id)
            ->assertJsonPath('impersonator.name', $admin->name)
            ->assertJsonStructure([
                'token',
                'warning',
                'user' => ['id', 'name', 'email', 'role', 'roles', 'permissions'],
                'impersonator' => ['id', 'name', 'email'],
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.impersonation_started',
            'entity_type' => 'User',
            'entity_id' => (string) $target->id,
        ]);
    }

    public function test_impersonated_user_can_stop_impersonation(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        $target = User::factory()->create(['role' => 'service_staff']);
        $target->assignRole('service_staff');

        $adminToken = $admin->createToken('admin-session')->plainTextToken;

        $start = $this->withToken($adminToken)
            ->postJson("/api/admin/users/{$target->id}/impersonate")
            ->assertOk()
            ->json();

        $impersonationToken = $start['token'];

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $target->id,
            'name' => 'impersonation:'.$admin->id,
        ]);

        Auth::forgetGuards();

        $stopResponse = $this->withToken($impersonationToken)
            ->postJson('/api/auth/impersonation/stop');
        $stopResponse
            ->assertOk()
            ->assertJsonPath('message', 'Impersonation ended.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $target->id,
            'name' => 'impersonation:'.$admin->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.impersonation_stopped',
            'entity_type' => 'User',
            'entity_id' => (string) $target->id,
        ]);
    }

    public function test_user_without_impersonate_permission_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->assignRole('office_admin');

        $target = User::factory()->create(['role' => 'service_staff']);
        $target->assignRole('service_staff');

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/users/{$target->id}/impersonate")
            ->assertForbidden();
    }

    public function test_system_admin_cannot_be_impersonated(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        $otherAdmin = User::factory()->create(['role' => 'system_admin']);
        $otherAdmin->assignRole('system_admin');

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/users/{$otherAdmin->id}/impersonate")
            ->assertForbidden();
    }

    public function test_admin_cannot_impersonate_self(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/users/{$admin->id}/impersonate")
            ->assertForbidden();
    }

    public function test_nested_impersonation_is_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        $target = User::factory()->create(['role' => 'service_staff']);
        $target->assignRole('service_staff');
        $target->givePermissionTo('users.impersonate');

        $third = User::factory()->create(['role' => 'service_staff']);
        $third->assignRole('service_staff');

        $impersonationToken = $target->createToken('impersonation:'.$admin->id)->plainTextToken;

        $this->withToken($impersonationToken)
            ->postJson("/api/admin/users/{$third->id}/impersonate")
            ->assertUnprocessable();
    }
}
