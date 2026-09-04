<?php

namespace Tests\Feature\Catalog;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfficeServiceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Office/service routes are permission-gated; roles must be seeded so
        // factory users get their Spatie roles.
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_system_admin_can_list_and_show_offices_and_services(): void
    {
        $registrar = $this->createOffice('Registrar', 'REG');
        $inactive = $this->createOffice('Inactive Office', 'OLD', ['active' => false]);
        $service = $this->createService($registrar);
        $this->createService($inactive, ['name' => 'Inactive Service', 'active' => false]);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->getJson('/api/offices?active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $registrar->id)
            ->assertJsonPath('data.0.services_count', 1);

        $this->getJson("/api/offices/{$registrar->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $registrar->id)
            ->assertJsonPath('data.services.0.id', $service->id);

        $this->getJson("/api/services?office_id={$registrar->id}&active=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $service->id)
            ->assertJsonPath('data.0.office.code', 'REG');
    }

    public function test_clients_browse_available_services_only(): void
    {
        $registrar = $this->createOffice('Registrar', 'REG');
        $service = $this->createService($registrar);
        $this->createService($registrar, ['name' => 'Inactive Service', 'active' => false]);

        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        // The client-facing catalog: only active services in active offices.
        $this->getJson('/api/services/available')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $service->id);

        // Clients cannot use the staff-facing service directory nor list offices.
        $this->getJson('/api/services')->assertForbidden();
        $this->getJson('/api/offices')->assertForbidden();
    }

    public function test_admin_can_create_and_update_office_with_schedules(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $response = $this->postJson('/api/offices', [
            'name' => 'Registrar',
            'code' => 'reg',
            'description' => 'Handles records and enrollment requests.',
            'schedules' => [
                [
                    'day_of_week' => 1,
                    'open_time' => '08:00',
                    'close_time' => '17:00',
                ],
                [
                    'day_of_week' => 0,
                    'is_closed' => true,
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'REG')
            ->assertJsonCount(2, 'data.schedules');

        $officeId = $response->json('data.id');

        $this->assertDatabaseHas('offices', [
            'id' => $officeId,
            'code' => 'REG',
        ]);

        $this->assertDatabaseHas('office_schedules', [
            'office_id' => $officeId,
            'day_of_week' => 0,
            'is_closed' => true,
            'open_time' => null,
            'close_time' => null,
        ]);

        $this->putJson("/api/offices/{$officeId}", [
            'name' => 'Office of the University Registrar',
            'active' => false,
            'schedules' => [
                [
                    'day_of_week' => 2,
                    'open_time' => '09:00',
                    'close_time' => '16:00',
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Office of the University Registrar')
            ->assertJsonPath('data.active', false)
            ->assertJsonCount(1, 'data.schedules');
    }

    public function test_office_schedule_validation_rejects_invalid_hours(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->postJson('/api/offices', [
            'name' => 'Registrar',
            'code' => 'REG',
            'schedules' => [
                [
                    'day_of_week' => 1,
                    'open_time' => '08:00',
                ],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedules.0.close_time');
    }

    public function test_admin_can_create_and_update_services(): void
    {
        $office = $this->createOffice('Registrar', 'REG');

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $response = $this->postJson('/api/services', [
            'office_id' => $office->id,
            'name' => 'Transcript Request',
            'description' => 'Request an official transcript of records.',
            'arta_classification' => 'complex',
            'priority_level' => 'high',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Transcript Request')
            ->assertJsonPath('data.office.id', $office->id);

        $serviceId = $response->json('data.id');

        $this->assertDatabaseHas('services', [
            'id' => $serviceId,
            'office_id' => $office->id,
            'arta_classification' => 'complex',
            'priority_level' => 'high',
        ]);

        $this->putJson("/api/services/{$serviceId}", [
            'priority_level' => 'medium',
        ])
            ->assertOk()
            ->assertJsonPath('data.priority_level', 'medium');
    }

    public function test_service_directory_is_searchable_without_selecting_an_office(): void
    {
        $registrar = $this->createOffice('Registrar', 'REG');
        $ict = $this->createOffice('Other Office', 'OTH');
        $inactiveOffice = $this->createOffice('Inactive Office', 'OLD', ['active' => false]);
        $transcript = $this->createService($registrar, ['name' => 'Transcript Request']);
        $this->createService($ict, ['name' => 'Password Reset']);
        $this->createService($registrar, ['name' => 'Inactive Transcript', 'active' => false]);
        $this->createService($inactiveOffice, ['name' => 'Archived Office Service']);

        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        // The client-facing catalog endpoint surfaces the directory search.
        $this->getJson('/api/services/available?q=Registrar')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $transcript->id)
            ->assertJsonPath('data.0.office.code', 'REG');

        $this->getJson('/api/services/available?q=OTH')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.office.code', 'OTH');
    }

    public function test_office_admin_manage_service_list_is_scoped_to_assigned_office(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $otherOffice = $this->createOffice('Other Office', 'OTH');
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($office);
        $activeService = $this->createService($office, ['name' => 'Certification Request']);
        $inactiveService = $this->createService($office, ['name' => 'Disabled Service', 'active' => false]);
        $this->createService($otherOffice, ['name' => 'Password Reset']);

        Sanctum::actingAs($officeAdmin);

        $this->getJson('/api/services?manage=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $activeService->id)
            ->assertJsonPath('data.1.id', $inactiveService->id);
    }

    public function test_services_cannot_be_created_for_inactive_offices(): void
    {
        $office = $this->createOffice('Inactive Office', 'OLD', ['active' => false]);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->postJson('/api/services', [
            'office_id' => $office->id,
            'name' => 'Archived Service',
            'arta_classification' => 'simple',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('office_id');
    }

    public function test_clients_cannot_mutate_catalog_resources(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $service = $this->createService($office);

        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $this->postJson('/api/offices', [
            'name' => 'Other Office',
            'code' => 'OTH',
        ])->assertForbidden();

        $this->putJson("/api/services/{$service->id}", [
            'name' => 'Updated',
        ])->assertForbidden();
    }

    public function test_office_admin_cannot_edit_offices_but_can_manage_schedules(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $otherOffice = $this->createOffice('Other Office', 'OTH');
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($office);

        Sanctum::actingAs($officeAdmin);

        // Office profile edits are system-admin only (offices.edit).
        $this->putJson("/api/offices/{$office->id}", [
            'name' => 'Office of the University Registrar',
        ])->assertForbidden();

        $this->putJson("/api/offices/{$office->id}", [
            'active' => false,
        ])->assertForbidden();

        $this->putJson("/api/offices/{$otherOffice->id}", [
            'name' => 'Unauthorized update',
        ])->assertForbidden();

        $this->postJson('/api/offices', [
            'name' => 'Accounting',
            'code' => 'ACC',
        ])->assertForbidden();

        $this->deleteJson("/api/offices/{$office->id}")
            ->assertForbidden();

        // Office admins hold offices.schedule.edit, so they manage schedules
        // of any office (permission-page-only, not membership-scoped).
        $this->putJson("/api/offices/{$office->id}/schedules", [
            'schedules' => [
                ['day_of_week' => 1, 'open_time' => '08:00', 'close_time' => '17:00'],
            ],
        ])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.day_of_week', 1);

        $this->putJson("/api/offices/{$otherOffice->id}/schedules", [
            'schedules' => [
                ['day_of_week' => 1, 'open_time' => '08:00', 'close_time' => '17:00'],
            ],
        ])->assertOk();
    }

    public function test_office_admin_can_manage_services_for_any_office_by_permission(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $otherOffice = $this->createOffice('Other Office', 'OTH');
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($office);
        $otherOfficeService = $this->createService($otherOffice);

        Sanctum::actingAs($officeAdmin);

        $response = $this->postJson('/api/services', [
            'office_id' => $office->id,
            'name' => 'Certification Request',
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
        ])
            ->assertCreated()
            ->assertJsonPath('data.office.id', $office->id);

        $serviceId = $response->json('data.id');

        $this->putJson("/api/services/{$serviceId}", [
            'name' => 'Updated Certification Request',
            'priority_level' => 'high',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Certification Request')
            ->assertJsonPath('data.priority_level', 'high');

        // Access is permission-page-only (office_admin holds office.services.*),
        // so the admin may manage services of any office, not just the assigned one.
        $this->postJson('/api/services', [
            'office_id' => $otherOffice->id,
            'name' => 'Another Office Service',
            'arta_classification' => 'simple',
        ])->assertCreated();

        $this->putJson("/api/services/{$otherOfficeService->id}", [
            'name' => 'Updated Other Office Service',
        ])->assertOk();

        $this->deleteJson("/api/services/{$otherOfficeService->id}")
            ->assertNoContent();

        $this->deleteJson("/api/services/{$serviceId}")
            ->assertNoContent();
    }

    public function test_catalog_delete_guards_records_used_by_tickets(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $service = $this->createService($office);
        $ticket = $this->createTicket($service);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->deleteJson("/api/services/{$service->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Service has tickets and cannot be deleted.');

        $this->deleteJson("/api/offices/{$office->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Office has tickets and cannot be deleted.');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function test_newly_created_office_does_not_inherit_data_from_existing_office(): void
    {
        // Create an existing office with schedules and a service
        $existing = $this->createOffice('Registrar', 'REG');
        $existing->schedules()->create([
            'day_of_week' => 1,
            'open_time' => '08:00',
            'close_time' => '17:00',
            'is_closed' => false,
        ]);
        $existing->schedules()->create([
            'day_of_week' => 2,
            'open_time' => '08:00',
            'close_time' => '17:00',
            'is_closed' => false,
        ]);
        $this->createService($existing, ['name' => 'Transcript']);

        // Staff the existing office
        $existing->staff()->attach(
            User::factory()->create(['role' => 'staff']),
        );

        // Now create a brand-new office via the API (no schedules)
        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $response = $this->postJson('/api/offices', [
            'name' => 'Admissions',
            'code' => 'ADM',
            'description' => 'Handles admissions.',
        ])
            ->assertCreated();

        $newId = $response->json('data.id');

        // The new office must have empty schedules and zero counts
        $response->assertJsonCount(0, 'data.schedules')
            ->assertJsonPath('data.services_count', 0)
            ->assertJsonPath('data.staff_count', 0);

        // The list endpoint must also show correct data
        $this->getJson('/api/offices')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'schedules', 'services_count', 'staff_count'],
                ],
            ]);

        // Confirm each office in the list has its own correct data
        $listData = $this->getJson('/api/offices')->json('data');
        foreach ($listData as $office) {
            if ($office['id'] === $newId) {
                $this->assertEmpty($office['schedules']);
                $this->assertEquals(0, $office['services_count']);
                $this->assertEquals(0, $office['staff_count']);
            } elseif ($office['id'] === $existing->id) {
                $this->assertCount(2, $office['schedules']);
                $this->assertEquals(1, $office['services_count']);
                $this->assertEquals(1, $office['staff_count']);
            }
        }

        // Show endpoint for the new office must also be clean
        $this->getJson("/api/offices/{$newId}")
            ->assertOk()
            ->assertJsonCount(0, 'data.schedules')
            ->assertJsonPath('data.services_count', 0)
            ->assertJsonPath('data.staff_count', 0);
    }

    private function createOffice(string $name, string $code, array $overrides = []): Office
    {
        return Office::create(array_merge([
            'name' => $name,
            'code' => $code,
            'description' => "{$name} description.",
            'active' => true,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createService(Office $office, array $overrides = []): UniversityService
    {
        return UniversityService::create(array_merge([
            'office_id' => $office->id,
            'name' => "{$office->name} Service",
            'description' => "Service handled by {$office->name}.",
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'active' => true,
        ], $overrides));
    }

    private function createTicket(UniversityService $service): Ticket
    {
        return Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => User::factory()->create(['role' => 'client'])->id,
            'office_id' => $service->office_id,
            'service_id' => $service->id,
            'origin_office_id' => $service->office_id,
            'current_office_id' => $service->office_id,
            'title' => 'Enrollment record request',
            'description' => 'I need a copy of my enrollment record.',
            'status' => 'submitted',
        ]);
    }
}
