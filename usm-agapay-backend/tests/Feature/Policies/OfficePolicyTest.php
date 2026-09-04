<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Office policy surface:
 *   view, create, edit/update, delete, viewSchedule, editSchedule,
 *   viewStaff, addStaff, removeStaff.
 *
 * No viewAny ability exists on OfficePolicy. CRUD is system-admin only
 * (offices.* permissions are granted solely to system_admin). Schedule
 * and staff management are permission-page-only: office admins hold the
 * relevant office.staff.* / offices.schedule.* permissions, so they may
 * manage any office regardless of membership. Users are created with a
 * `role` column and the UserObserver auto-syncs the Spatie role.
 */
class OfficePolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_view_requires_the_offices_view_permission(): void
    {
        $office = $this->createOffice();

        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('view', $office));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('view', $office));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('view', $office));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('view', $office));
    }

    public function test_create_requires_the_offices_create_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('create', Office::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('create', Office::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('create', Office::class));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('create', Office::class));
    }

    public function test_update_requires_the_offices_edit_permission(): void
    {
        $office = $this->createOffice();

        // Only system admin holds offices.edit.
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('update', $office));
        // Office admins lack offices.edit even when they manage the office.
        $this->assertFalse(Gate::forUser($this->user('office_admin', $office))->allows('update', $office));
        $this->assertFalse(Gate::forUser($this->user('service_staff', $office))->allows('update', $office));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('update', $office));
    }

    public function test_delete_requires_the_offices_delete_permission(): void
    {
        $office = $this->createOffice();

        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('delete', $office));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('delete', $office));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('delete', $office));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('delete', $office));
    }

    public function test_view_and_edit_schedule_require_the_schedule_permissions(): void
    {
        $office = $this->createOffice();

        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('viewSchedule', $office));
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('editSchedule', $office));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('viewSchedule', $office));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('editSchedule', $office));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('viewSchedule', $office));
    }

    public function test_view_staff_requires_the_office_staff_view_permission(): void
    {
        $office = $this->createOffice();

        $this->assertTrue(Gate::forUser($this->user('office_admin', $office))->allows('viewStaff', $office));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('viewStaff', $office));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('viewStaff', $office));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('viewStaff', $office));
    }

    public function test_add_and_remove_staff_require_the_office_staff_permissions(): void
    {
        $office = $this->createOffice();

        $this->assertTrue(Gate::forUser($this->user('office_admin', $office))->allows('addStaff', $office));
        $this->assertTrue(Gate::forUser($this->user('office_admin', $office))->allows('removeStaff', $office));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('addStaff', $office));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('removeStaff', $office));
    }

    public function test_office_admin_can_manage_staff_for_any_office_by_permission(): void
    {
        $office = $this->createOffice();

        // Access is permission-page-only: office_admin holds the office.staff.*
        // permissions, so they can manage staff of any office, not just an
        // office they are assigned/membership of.
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('viewStaff', $office));
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('addStaff', $office));
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('removeStaff', $office));
    }

    private function user(string $role, ?Office $office = null): User
    {
        $user = User::factory()->create(['role' => $role]);
        if ($office !== null) {
            $user->offices()->attach($office);
        }
        return $user;
    }

    private function createOffice(string $name = 'Registrar', string $code = 'REG'): Office
    {
        return Office::create([
            'name' => $name,
            'code' => $code,
            'description' => "{$name} description.",
            'active' => true,
        ]);
    }
}
