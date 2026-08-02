<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ServicePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_any_is_allowed_for_staff_and_clients_and_denied_for_guests(): void
    {
        // system_admin/office_admin hold office.services.view, clients hold
        // tickets.create; service_staff holds neither and is denied.
        foreach (['system_admin', 'office_admin', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertTrue(
                Gate::forUser($user)->allows('viewAny', Service::class),
                "Role [{$role}] should be allowed to viewAny services."
            );
        }

        $staff = User::factory()->create(['role' => 'service_staff']);
        $this->assertFalse(
            Gate::forUser($staff)->allows('viewAny', Service::class),
            'service_staff must not viewAny services.'
        );

        $this->assertFalse(
            Gate::allows('viewAny', Service::class),
            'Unauthenticated guests must not viewAny services.'
        );
    }

    public function test_view_is_allowed_for_staff_and_clients(): void
    {
        $service = $this->createService();

        foreach (['system_admin', 'office_admin', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertTrue(
                Gate::forUser($user)->allows('view', $service),
                "Role [{$role}] should be allowed to view services."
            );
        }

        $staff = User::factory()->create(['role' => 'service_staff']);
        $this->assertFalse(
            Gate::forUser($staff)->allows('view', $service),
            'service_staff must not view services.'
        );
    }

    public function test_create_is_allowed_only_for_admins(): void
    {
        foreach (['service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('create', Service::class),
                "Role [{$role}] must not create services."
            );
        }

        foreach (['system_admin', 'office_admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertTrue(
                Gate::forUser($user)->allows('create', Service::class),
                "Role [{$role}] should be allowed to create services."
            );
        }
    }

    public function test_update_is_allowed_for_system_admin_and_managing_office_admin(): void
    {
        $service = $this->createService('Registrar', 'REG');
        $otherService = $this->createService('ICT', 'ICT');

        // system_admin
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('update', $service),
            'System admin should be allowed to update any service.'
        );

        // office_admin who manages the owning office
        $managingAdmin = User::factory()->create(['role' => 'office_admin']);
        $managingAdmin->offices()->attach($service->office);
        $this->assertTrue(
            Gate::forUser($managingAdmin)->allows('update', $service),
            'Office admin managing the service\'s office should update it.'
        );

        // office_admin not managing the office
        $otherAdmin = User::factory()->create(['role' => 'office_admin']);
        $otherAdmin->offices()->attach($otherService->office);
        $this->assertFalse(
            Gate::forUser($otherAdmin)->allows('update', $service),
            'Office admin not managing the service\'s office must not update it.'
        );

        // service_staff and client cannot
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($service->office);
        $client = User::factory()->create(['role' => 'client']);
        $this->assertFalse(Gate::forUser($staff)->allows('update', $service));
        $this->assertFalse(Gate::forUser($client)->allows('update', $service));
    }

    public function test_delete_is_allowed_for_system_admin_and_managing_office_admin(): void
    {
        $service = $this->createService('Registrar', 'REG');
        $otherService = $this->createService('ICT', 'ICT');

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('delete', $service),
            'System admin should be allowed to delete any service.'
        );

        $managingAdmin = User::factory()->create(['role' => 'office_admin']);
        $managingAdmin->offices()->attach($service->office);
        $this->assertTrue(
            Gate::forUser($managingAdmin)->allows('delete', $service),
            'Office admin managing the service\'s office should delete it.'
        );

        $otherAdmin = User::factory()->create(['role' => 'office_admin']);
        $otherAdmin->offices()->attach($otherService->office);
        $this->assertFalse(
            Gate::forUser($otherAdmin)->allows('delete', $service),
            'Office admin not managing the service\'s office must not delete it.'
        );

        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($service->office);
        $client = User::factory()->create(['role' => 'client']);
        $this->assertFalse(Gate::forUser($staff)->allows('delete', $service));
        $this->assertFalse(Gate::forUser($client)->allows('delete', $service));
    }

    private function createService(string $officeName = 'Registrar', string $officeCode = 'REG'): Service
    {
        $office = Office::create([
            'name' => $officeName,
            'code' => $officeCode,
            'description' => "{$officeName} description.",
            'active' => true,
        ]);

        return Service::create([
            'office_id' => $office->id,
            'name' => "{$officeName} Service",
            'description' => "Service handled by {$officeName}.",
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'required_documents' => "Valid ID\nRequest form",
            'active' => true,
        ]);
    }
}
