<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * User policy surface:
 *   viewAny, view, create, update, delete, viewStaff, addStaff,
 *   removeStaff, impersonate.
 *
 * Staff management abilities (viewStaff/addStaff/removeStaff) are granted
 * to office admins. User administration is system-admin only. Users are
 * created with a `role` column and the UserObserver auto-syncs the Spatie
 * role from RolePermissionSeeder.
 */
class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_view_any_requires_the_users_view_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('viewAny', User::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('viewAny', User::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('viewAny', User::class));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('viewAny', User::class));
    }

    public function test_view_requires_the_users_view_permission(): void
    {
        $target = User::factory()->create(['role' => 'client']);

        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('view', $target));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('view', $target));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('view', $target));
    }

    public function test_create_and_update_require_the_users_edit_permission(): void
    {
        $target = User::factory()->create(['role' => 'client']);

        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('create', User::class));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('update', $target));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('create', User::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('update', $target));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('update', $target));
    }

    public function test_delete_requires_the_users_delete_permission(): void
    {
        $target = User::factory()->create(['role' => 'client']);

        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('delete', $target));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('delete', $target));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('delete', $target));
    }

    public function test_view_staff_requires_the_office_staff_view_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('viewStaff', User::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('viewStaff', User::class));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('viewStaff', User::class));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('viewStaff', User::class));
    }

    public function test_add_and_remove_staff_require_the_office_staff_permissions(): void
    {
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('addStaff', User::class));
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('removeStaff', User::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('addStaff', User::class));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('removeStaff', User::class));
    }

    public function test_impersonate_requires_the_users_impersonate_permission(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        // Only system admin holds users.impersonate.
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('impersonate', $client));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('impersonate', $client));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('impersonate', $client));
    }

    public function test_impersonate_system_admin_passes_via_the_global_grant(): void
    {
        $admin = $this->user('system_admin');

        // The AppServiceProvider Gate::before override grants system admin every
        // ability, so the policy's self/system-admin/suspended guards are
        // bypassed here. The ImpersonationController re-enforces those hard
        // rules before calling authorize().
        $this->assertTrue(Gate::forUser($admin)->allows('impersonate', $admin));
        $this->assertTrue(Gate::forUser($admin)->allows('impersonate', $this->user('system_admin')));

        $suspended = User::factory()->create(['role' => 'client', 'status' => 'suspended']);
        $this->assertTrue(Gate::forUser($admin)->allows('impersonate', $suspended));
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }
}
