<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class OfficePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_any_is_allowed_only_for_system_admin(): void
    {
        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('viewAny', Office::class),
                "Role [{$role}] must not viewAny offices."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('viewAny', Office::class),
            'System admin should be allowed to viewAny offices.'
        );

        $this->assertFalse(
            Gate::allows('viewAny', Office::class),
            'Unauthenticated guests must not viewAny offices.'
        );
    }

    public function test_view_is_allowed_only_for_system_admin(): void
    {
        $office = $this->createOffice();

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('view', $office),
                "Role [{$role}] must not view offices."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('view', $office),
            'System admin should be allowed to view offices.'
        );
    }

    public function test_create_is_allowed_only_for_system_admin(): void
    {
        $office = $this->createOffice();

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('create', Office::class),
                "Role [{$role}] must not create offices."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('create', Office::class),
            'System admin must be allowed to create offices.'
        );
    }

    public function test_update_is_allowed_for_system_admin_and_managing_office_admin(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $otherOffice = $this->createOffice('ICT', 'ICT');

        // system_admin can update any office
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('update', $office),
            'System admin should be allowed to update any office.'
        );

        // office_admin who manages the office can update
        $managingAdmin = User::factory()->create(['role' => 'office_admin']);
        $managingAdmin->offices()->attach($office);
        $this->assertTrue(
            Gate::forUser($managingAdmin)->allows('update', $office),
            'Office admin assigned to the office should be allowed to update.'
        );

        // office_admin who does not manage the office cannot
        $otherAdmin = User::factory()->create(['role' => 'office_admin']);
        $otherAdmin->offices()->attach($otherOffice);
        $this->assertFalse(
            Gate::forUser($otherAdmin)->allows('update', $office),
            'Office admin not assigned to the office must not update it.'
        );

        // service_staff and client cannot
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($office);
        $client = User::factory()->create(['role' => 'client']);
        $this->assertFalse(Gate::forUser($staff)->allows('update', $office));
        $this->assertFalse(Gate::forUser($client)->allows('update', $office));
    }

    public function test_delete_is_allowed_only_for_system_admin(): void
    {
        $office = $this->createOffice();

        // even an office_admin who manages this office cannot delete
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($office);

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('delete', $office),
                "Role [{$role}] must not delete offices."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('delete', $office),
            'System admin must be allowed to delete offices.'
        );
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
