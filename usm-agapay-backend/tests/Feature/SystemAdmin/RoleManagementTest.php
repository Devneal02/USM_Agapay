<?php

namespace Tests\Feature\SystemAdmin;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Support\RoleDefaultPermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'presentation_profile' => 'STAFF',
            'permissions' => ['profile.view', 'faq.view'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'registrar_staff')
            ->assertJsonPath('data.name', 'Registrar Staff')
            ->assertJsonPath('data.presentation_profile', 'STAFF')
            ->assertJsonPath('data.users_count', 0)
            ->assertJsonCount(2, 'data.permissions');

        $role = Role::where('name', 'registrar_staff')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('profile.view'));
        $this->assertTrue($role->hasPermissionTo('faq.view'));
        $this->assertSame('STAFF', $role->presentation_profile);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role.created',
            'entity_type' => 'Role',
            'entity_id' => (string) $role->id,
        ]);
    }

    public function test_creating_a_role_requires_a_presentation_profile(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/roles', [
            'name' => 'registrar_staff',
            'display_name' => 'Registrar Staff',
            'permissions' => ['profile.view'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('presentation_profile');
    }

    public function test_creating_a_role_rejects_an_unknown_presentation_profile(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/roles', [
            'name' => 'registrar_staff',
            'display_name' => 'Registrar Staff',
            'presentation_profile' => 'GUEST',
            'permissions' => ['profile.view'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('presentation_profile');
    }

    public function test_admin_can_update_a_roles_presentation_profile(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::create([
            'name' => 'registrar_staff',
            'guard_name' => 'web',
            'display_name' => 'Registrar Staff',
            'presentation_profile' => 'STAFF',
        ]);

        $this->putJson("/api/admin/roles/{$role->id}", [
            'name' => 'Registrar Staff',
            'presentation_profile' => 'CLIENT',
        ])
            ->assertOk()
            ->assertJsonPath('data.presentation_profile', 'CLIENT');

        $this->assertSame('CLIENT', $role->fresh()->presentation_profile);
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
            ->assertJsonPath('data.presentation_profile', 'OFFICE')
            ->assertJsonPath('data.users_count', 0);

        $clone = Role::where('name', 'office_admin_clone')->firstOrFail();
        $this->assertSame('OFFICE', $clone->presentation_profile);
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

    public function test_role_name_can_be_a_display_name(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/roles', [
            'name' => 'Registrar Staff',
            'display_name' => 'Registrar Staff',
            'presentation_profile' => 'STAFF',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Registrar Staff')
            ->assertJsonPath('data.slug', 'Registrar Staff');

        $this->assertDatabaseHas('roles', ['name' => 'Registrar Staff']);
    }

    public function test_builtin_roles_ship_with_predefined_presentation_profiles(): void
    {
        $expected = [
            'client' => 'CLIENT',
            'service_staff' => 'STAFF',
            'office_admin' => 'OFFICE',
            'system_admin' => 'SYSTEM',
        ];

        foreach ($expected as $slug => $profile) {
            $role = Role::where('name', $slug)->firstOrFail();
            $this->assertSame($profile, $role->presentation_profile, "Role '{$slug}' profile mismatch.");
        }
    }

    public function test_auth_me_returns_the_roles_presentation_profile(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('presentation_profile', 'SYSTEM');
    }

    public function test_role_catalog_requires_permissions_view(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/roles')
            ->assertForbidden();
    }

    public function test_user_with_permissions_view_can_list_roles_but_not_mutate_them(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $user->givePermissionTo('permissions.view');
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/roles')->assertOk();
        $this->getJson('/api/admin/roles/permissions')->assertOk();
        $this->getJson('/api/admin/roles/dependencies')->assertOk();

        $this->postJson('/api/admin/roles', [
            'name' => 'unauthorized_role',
            'display_name' => 'Unauthorized Role',
            'presentation_profile' => 'CLIENT',
        ])->assertForbidden();
    }

    public function test_creating_a_role_requires_roles_create(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $user->givePermissionTo(['permissions.view', 'roles.create']);
        Sanctum::actingAs($user);

        $this->postJson('/api/admin/roles', [
            'name' => 'registrar_staff',
            'display_name' => 'Registrar Staff',
            'description' => 'Handles registrar service requests.',
            'presentation_profile' => 'STAFF',
            'permissions' => ['profile.view', 'faq.view'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'registrar_staff');
    }

    public function test_role_payload_marks_builtin_roles(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/roles')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'client')
            ->assertJsonPath('data.0.is_built_in', true);
    }

    public function test_admin_can_edit_a_custom_role_metadata_and_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::create([
            'name' => 'registrar_staff',
            'guard_name' => 'web',
            'display_name' => 'Registrar Staff',
            'description' => 'Before',
            'presentation_profile' => 'STAFF',
        ]);
        $role->syncPermissions(['profile.view']);

        $this->putJson("/api/admin/roles/{$role->id}", [
            'name' => 'Registrar Officer',
            'description' => 'After',
            'presentation_profile' => 'OFFICE',
            'permissions' => ['profile.view', 'faq.view', 'dashboard.view'],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Registrar Officer')
            ->assertJsonPath('data.description', 'After')
            ->assertJsonPath('data.presentation_profile', 'OFFICE')
            ->assertJsonPath('data.slug', 'registrar_staff')
            ->assertJsonCount(3, 'data.permissions');

        $this->assertSame('Registrar Officer', $role->fresh()->display_name);
        $this->assertTrue($role->fresh()->hasPermissionTo('dashboard.view'));
    }

    public function test_builtin_role_cannot_be_renamed(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::where('name', 'client')->firstOrFail();

        $this->putJson("/api/admin/roles/{$role->id}", [
            'name' => 'Renamed Client',
            'presentation_profile' => 'CLIENT',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertNotSame('Renamed Client', $role->fresh()->display_name);
    }

    public function test_builtin_role_cannot_change_presentation_profile(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::where('name', 'client')->firstOrFail();

        $this->putJson("/api/admin/roles/{$role->id}", [
            'name' => $role->display_name ?: $role->name,
            'presentation_profile' => 'OFFICE',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('presentation_profile');

        $this->assertSame('CLIENT', $role->fresh()->presentation_profile);
    }

    public function test_builtin_role_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::where('name', 'service_staff')->firstOrFail();

        $this->deleteJson("/api/admin/roles/{$role->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseHas('roles', ['name' => 'service_staff']);
    }

    public function test_custom_role_with_users_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::create([
            'name' => 'registrar_staff',
            'guard_name' => 'web',
            'display_name' => 'Registrar Staff',
            'presentation_profile' => 'STAFF',
        ]);

        $users = User::factory()->count(2)->create();
        $users->each->assignRole($role);

        $this->deleteJson("/api/admin/roles/{$role->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseHas('roles', ['name' => 'registrar_staff']);
    }

    public function test_admin_can_delete_a_custom_role(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::create([
            'name' => 'registrar_staff',
            'guard_name' => 'web',
            'display_name' => 'Registrar Staff',
            'presentation_profile' => 'STAFF',
        ]);

        $this->deleteJson("/api/admin/roles/{$role->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Role deleted successfully.');

        $this->assertDatabaseMissing('roles', ['name' => 'registrar_staff']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'role.deleted',
            'entity_type' => 'Role',
            'entity_id' => (string) $role->id,
        ]);
    }

    public function test_show_returns_the_assigned_users(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::where('name', 'office_admin')->firstOrFail();
        $users = User::factory()->count(2)->create(['role' => 'office_admin']);
        $users->each->assignRole('office_admin');

        $this->getJson("/api/admin/roles/{$role->id}")
            ->assertOk()
            ->assertJsonPath('data.slug', 'office_admin')
            ->assertJsonPath('data.users_count', 2)
            ->assertJsonCount(2, 'data.users');
    }

    public function test_changing_a_users_role_requires_roles_assign_role(): void
    {
        $manager = User::factory()->create(['role' => 'client']);
        $manager->givePermissionTo(['users.view', 'users.edit']);
        Sanctum::actingAs($manager);

        $target = User::factory()->create(['role' => 'client']);
        $target->assignRole('client');

        $this->putJson("/api/admin/users/{$target->id}/role", [
            'role' => 'service_staff',
        ])->assertForbidden();

        $manager->givePermissionTo('roles.assign_role');

        // Delegation also requires the operator to hold the role's privileges.
        $this->putJson("/api/admin/users/{$target->id}/role", [
            'role' => 'service_staff',
        ])->assertForbidden();
        $manager->givePermissionTo(Role::findByName('service_staff', 'web')->permissions);

        $this->putJson("/api/admin/users/{$target->id}/role", [
            'role' => 'service_staff',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'service_staff');

        $this->assertSame('service_staff', $target->fresh()->role);
        $this->assertTrue($target->fresh()->hasRole('service_staff'));
    }

    public function test_restore_defaults_resets_a_builtin_role_to_the_seeded_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::where('name', 'client')->firstOrFail();
        $role->syncPermissions([
            'tickets.view', 'tickets.details', 'tickets.open', 'tickets.transfer',
            'offices.schedule.view', 'offices.schedule.edit',
        ]);

        $this->postJson("/api/admin/roles/{$role->id}/restore-defaults")
            ->assertOk();

        $role->refresh();

        $this->assertEqualsCanonicalizing(
            RoleDefaultPermissions::for('client'),
            $role->permissions->pluck('name')->all(),
        );

        foreach (RoleDefaultPermissions::for('client') as $permission) {
            $this->assertTrue($role->hasPermissionTo($permission), "client role missing '{$permission}'.");
        }

        $this->assertFalse($role->hasPermissionTo('tickets.open'));
        $this->assertFalse($role->hasPermissionTo('tickets.transfer'));
        $this->assertFalse($role->hasPermissionTo('offices.schedule.view'));
        $this->assertFalse($role->hasPermissionTo('offices.schedule.edit'));
    }

    public function test_restore_defaults_keeps_tickets_view_for_system_admin(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $role = Role::where('name', 'system_admin')->firstOrFail();

        $this->postJson("/api/admin/roles/{$role->id}/restore-defaults")
            ->assertOk();

        $role->refresh();

        $this->assertTrue($role->hasPermissionTo('tickets.view'));
        $this->assertFalse($role->hasPermissionTo('tickets.create'));
    }

    public function test_duplicate_display_name_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $first = Role::create([
            'name' => 'registrar_staff',
            'guard_name' => 'web',
            'display_name' => 'Registrar Staff',
            'presentation_profile' => 'STAFF',
        ]);

        $second = Role::create([
            'name' => 'registrar_officer',
            'guard_name' => 'web',
            'display_name' => 'Registrar Officer',
            'presentation_profile' => 'STAFF',
        ]);

        $this->putJson("/api/admin/roles/{$second->id}", [
            'name' => 'Registrar Staff',
            'presentation_profile' => 'STAFF',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertNotSame($first->display_name, $second->fresh()->display_name);
    }

    public function test_admin_can_assign_a_custom_role_to_a_user(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        Role::create([
            'name' => 'registrar_staff',
            'guard_name' => 'web',
            'display_name' => 'Registrar Staff',
            'presentation_profile' => 'STAFF',
        ]);

        $target = User::factory()->create(['role' => 'client']);
        $target->assignRole('client');

        $this->putJson("/api/admin/users/{$target->id}/role", [
            'role' => 'registrar_staff',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'registrar_staff');

        $this->assertSame('registrar_staff', $target->fresh()->role);
        $this->assertTrue($target->fresh()->hasRole('registrar_staff'));
    }
}
