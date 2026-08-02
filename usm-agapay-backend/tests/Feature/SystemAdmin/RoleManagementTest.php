<?php

namespace Tests\Feature\SystemAdmin;

use App\Domain\Auth\Models\User;
use App\Events\NotificationSent;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests for the role creation and cloning endpoints
 * registered under /api/admin/roles.
 */
class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_create_a_role_with_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/roles', [
            'name' => 'registrar_staff',
            'display_name' => 'Registrar Staff',
            'description' => 'Handles registrar service requests.',
            'permissions' => ['profile.view', 'faq.view'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'registrar_staff')
            ->assertJsonPath('data.name', 'Registrar Staff')
            ->assertJsonPath('data.users_count', 0)
            ->assertJsonCount(2, 'data.permissions');

        $role = Role::where('name', 'registrar_staff')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('profile.view'));
        $this->assertTrue($role->hasPermissionTo('faq.view'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role.created',
            'entity_type' => 'Role',
            'entity_id' => (string) $role->id,
        ]);
    }

    public function test_admin_can_clone_a_role_copying_permissions_only(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        $source = Role::where('name', 'office_admin')->firstOrFail();
        $sourceUsers = User::factory()->count(2)->create(['role' => 'office_admin']);
        $sourceUsers->each->assignRole('office_admin');

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/roles/{$source->id}/clone")
            ->assertCreated()
            ->assertJsonPath('data.slug', 'office_admin_clone')
            ->assertJsonPath('data.users_count', 0);

        $clone = Role::where('name', 'office_admin_clone')->firstOrFail();
        $this->assertCount($source->permissions()->count(), $clone->permissions()->get());

        foreach ($source->permissions as $permission) {
            $this->assertTrue($clone->hasPermissionTo($permission->name));
        }

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role.cloned',
            'entity_type' => 'Role',
            'entity_id' => (string) $clone->id,
        ]);
    }

    public function test_duplicate_role_slug_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/roles', [
            'name' => 'office_admin',
            'display_name' => 'Duplicate Office Admin',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_role_slug_must_be_a_valid_lowercase_identifier(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/roles', [
            'name' => 'Invalid Slug!',
            'display_name' => 'Invalid',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_permission_change_notifies_every_user_assigned_to_the_role(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::where('name', 'office_admin')->firstOrFail();

        $members = User::factory()->count(2)->create(['role' => 'office_admin']);
        $members->each->assignRole('office_admin');

        Event::fake([NotificationSent::class]);

        $this->patchJson("/api/admin/roles/{$role->id}", [
            'name' => 'Office Admin',
            'permissions' => ['profile.view', 'faq.view', 'tickets.view'],
        ])->assertOk();

        foreach ($members as $member) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $member->id,
                'type' => 'rbac.role_permissions_changed',
            ]);
        }

        Event::assertDispatched(NotificationSent::class, 2);
    }
}
