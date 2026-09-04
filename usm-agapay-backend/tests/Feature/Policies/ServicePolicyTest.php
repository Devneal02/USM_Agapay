<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Service policy surface:
 *   view, create, edit/update, delete.
 *
 * No viewAny ability exists on ServicePolicy. View is open to office
 * admins (office.services.view) and clients (tickets.create). Mutation
 * is permission-page-only: office admins holding the office.services.*
 * permissions may manage services of any office. Users are created with
 * a `role` column and the UserObserver auto-syncs the Spatie role.
 */
class ServicePolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_view_requires_the_service_view_or_ticket_create_permission(): void
    {
        $service = $this->createService();

        // Office admin holds office.services.view.
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('view', $service));
        // Client holds tickets.create.
        $this->assertTrue(Gate::forUser($this->user('client'))->allows('view', $service));
        // Service staff hold neither.
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('view', $service));
        // System admin holds office.services.view via the all-permissions grant.
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('view', $service));
    }

    public function test_create_requires_the_office_services_create_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('office_admin'))->allows('create', Service::class));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('create', Service::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('create', Service::class));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('create', Service::class));
    }

    public function test_update_and_delete_require_the_office_services_permissions(): void
    {
        $service = $this->createService();
        $otherService = $this->createService('ICT', 'ICT');

        $managingAdmin = $this->user('office_admin', $service->office);
        $this->assertTrue(Gate::forUser($managingAdmin)->allows('update', $service));
        $this->assertTrue(Gate::forUser($managingAdmin)->allows('delete', $service));

        // Access is permission-page-only: office_admin holds the
        // office.services.edit/delete permissions regardless of membership,
        // so they may mutate services of any office.
        $otherAdmin = $this->user('office_admin', $otherService->office);
        $this->assertTrue(Gate::forUser($otherAdmin)->allows('update', $service));
        $this->assertTrue(Gate::forUser($otherAdmin)->allows('delete', $service));

        $staff = $this->user('service_staff', $service->office);
        $client = $this->user('client');
        $this->assertFalse(Gate::forUser($staff)->allows('update', $service));
        $this->assertFalse(Gate::forUser($client)->allows('delete', $service));

        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('update', $service));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('delete', $service));
    }

    private function user(string $role, ?Office $office = null): User
    {
        $user = User::factory()->create(['role' => $role]);
        if ($office !== null) {
            $user->offices()->attach($office);
        }
        return $user;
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
