<?php

namespace Tests\Feature\Dashboard;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAssignment;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        Carbon::setTestNow(Carbon::parse('Monday 2026-06-15 02:00:00'));    // PH 10:00 AM
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_client_ticket_summary_is_scoped_to_own_tickets(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $otherClient = User::factory()->create(['role' => 'client']);
        $service = $this->createService();

        $this->createTicket($client, $service, ['status' => 'submitted']);
        $this->createTicket($client, $service, ['status' => 'resolved']);
        $this->createTicket($client, $service, ['status' => 'cancelled_by_client']);
        $this->createTicket($otherClient, $service, ['status' => 'closed']);

        Sanctum::actingAs($client);

        $this->getJson('/api/dashboard/ticket-summary')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.resolved', 1)
            ->assertJsonPath('data.cancelled', 1)
            ->assertJsonPath('data.closed', 0);
    }

    public function test_office_admin_summary_includes_tickets_in_their_offices(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $otherAdmin = User::factory()->create(['role' => 'office_admin']);
        $registrar = $this->createOffice('Registrar', 'REG');
        $admissions = $this->createOffice('Admissions', 'ADM');
        $admin->offices()->attach($registrar->id);
        $otherAdmin->offices()->attach($admissions->id);

        $client = User::factory()->create(['role' => 'client']);

        $this->createTicket($client, $this->createServiceForOffice($registrar), ['status' => 'in_progress']);
        $this->createTicket($client, $this->createServiceForOffice($admissions), ['status' => 'closed']);

        Sanctum::actingAs($admin);

        $this->getJson('/api/dashboard/ticket-summary')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.open', 1)
            ->assertJsonPath('data.closed', 0);
    }

    public function test_staff_with_resolve_permission_sees_only_their_assigned_tickets(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $registrar = $this->createOffice('Registrar', 'REG');
        $staff->offices()->attach($registrar->id);

        $client = User::factory()->create(['role' => 'client']);

        $assigned = $this->createTicket($client, $this->createServiceForOffice($registrar), ['status' => 'open']);
        $this->createTicket($client, $this->createServiceForOffice($registrar), ['status' => 'closed']);
        $this->createTicket($client, $this->createService('Admissions', 'ADM'), ['status' => 'closed']);

        TicketAssignment::create([
            'ticket_id' => $assigned->id,
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        Sanctum::actingAs($staff);

        $this->getJson('/api/dashboard/ticket-summary')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.open', 1)
            ->assertJsonPath('data.closed', 0);
    }

    public function test_system_admin_summary_sees_all_tickets(): void
    {
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $clientA = User::factory()->create(['role' => 'client']);
        $clientB = User::factory()->create(['role' => 'client']);

        $this->createTicket($clientA, $this->createService(), ['status' => 'open']);
        $this->createTicket($clientB, $this->createService('Admissions', 'ADM'), ['status' => 'closed']);

        Sanctum::actingAs($systemAdmin);

        $this->getJson('/api/dashboard/ticket-summary')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.closed', 1);
    }

    public function test_ticket_summary_requires_authentication(): void
    {
        $this->getJson('/api/dashboard/ticket-summary')->assertUnauthorized();
    }

    public function test_ticket_summary_requires_tickets_view_permission(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $user->syncRoles([]);

        Sanctum::actingAs($user);

        $this->getJson('/api/dashboard/ticket-summary')->assertForbidden();
    }

    public function test_office_report_charts_use_the_same_filtered_tickets_as_totals(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $office = $this->createOffice('Registrar', 'REG');
        $admin->offices()->attach($office->id);
        $service = $this->createServiceForOffice($office);
        $otherService = $this->createServiceForOffice($office);
        $otherService->update(['name' => 'Other service']);
        $this->createTicket($client, $service, ['status' => 'open']);
        $this->createTicket($client, $service, ['status' => 'resolved', 'resolved_at' => now()]);
        $this->createTicket($client, $otherService, ['status' => 'open']);

        Sanctum::actingAs($admin);
        $response = $this->getJson('/api/reports/performance/office?' . http_build_query([
            'office_id' => $office->id, 'status' => 'open', 'category' => $service->name,
        ]))->assertOk()->assertJsonPath('data.total_tickets', 1);

        $this->assertSame(1, array_sum(array_column($response->json('data.monthly_ticket_volume'), 'total')));
        $this->assertSame(1, array_sum(array_column($response->json('data.ticket_categories'), 'count')));
        $this->assertSame([['status' => 'open', 'count' => 1]], $response->json('data.status_distribution'));
        $this->assertSame([], $response->json('data.resolution_trends'));
    }

    public function test_dated_office_report_counts_only_transfers_within_the_period(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $office = $this->createOffice('Registrar', 'REG');
        $other = $this->createOffice('Admissions', 'ADM');
        $third = $this->createOffice('Finance', 'FIN');
        $admin->offices()->attach($office->id);
        $service = $this->createServiceForOffice($office);
        $otherService = $this->createServiceForOffice($other);
        $thirdService = $this->createServiceForOffice($third);
        $ticket = $this->createTicket($admin, $service);
        foreach ([
            [$service, $otherService, '2026-06-14 23:59:59'],
            [$service, $otherService, '2026-06-15 00:00:00'],
            [$otherService, $service, '2026-06-15 23:59:59'],
            [$service, $otherService, '2026-06-16 00:00:00'],
            [$otherService, $service, '2026-06-14 23:59:59'],
            [$otherService, $service, '2026-06-16 00:00:00'],
            [$otherService, $thirdService, '2026-06-15 12:00:00'],
        ] as [$origin, $destination, $at]) {
            \App\Domain\Ticket\Models\TicketTransfer::create([
                'ticket_id' => $ticket->id,
                'origin_service_id' => $origin->id,
                'origin_office_id' => $origin->office_id,
                'destination_service_id' => $destination->id,
                'destination_office_id' => $destination->office_id,
                'transfer_reason' => 'Report regression test',
                'transferred_by' => $admin->id,
                'transferred_at' => $at,
            ]);
        }
        Sanctum::actingAs($admin);
        $this->getJson('/api/reports/performance/office?' . http_build_query([
            'office_id' => $office->id, 'date_from' => '2026-06-15', 'date_to' => '2026-06-15',
        ]))->assertOk()->assertJsonPath('data.ticket_reassignments.total_reassignments', 2);
    }

    public function test_dated_staff_report_with_assigned_and_resolved_tickets(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        foreach (['open', 'resolved'] as $status) {
            $ticket = $this->createTicket($staff, $service, [
                'status' => $status,
                'resolved_at' => $status === 'resolved' ? now()->addHours(2) : null,
            ]);
            TicketAssignment::create([
                'ticket_id' => $ticket->id, 'staff_id' => $staff->id,
                'assigned_by' => $staff->id, 'assigned_at' => now()->addHour(),
            ]);
        }
        Sanctum::actingAs($staff);
        $this->getJson('/api/reports/performance/staff?date_from=2026-06-15&date_to=2026-06-15')
            ->assertOk()->assertJsonPath('data.total_assigned', 2)
            ->assertJsonPath('data.total_resolved', 1)
            ->assertJsonCount(2, 'data.recent_tickets');
    }

    public function test_performance_reports_require_authentication(): void
    {
        $this->getJson('/api/reports/performance/office?date_from=2026-06-15&date_to=2026-06-15')
            ->assertUnauthorized();
        $this->getJson('/api/reports/performance/staff?date_from=2026-06-15&date_to=2026-06-15')
            ->assertUnauthorized();
    }
    private function createService(string $officeName = 'Registrar', string $officeCode = 'REG'): UniversityService
    {
        return $this->createServiceForOffice($this->createOffice($officeName, $officeCode));
    }

    private function createServiceForOffice(Office $office): UniversityService
    {
        return UniversityService::create([
            'office_id' => $office->id,
            'name' => "{$office->name} Service",
            'description' => "Service handled by {$office->name}.",
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'active' => true,
        ]);
    }

    private function createOffice(string $name, string $code): Office
    {
        $office = Office::create([
            'name' => $name,
            'code' => $code,
            'description' => "{$name} description.",
            'active' => true,
        ]);

        foreach (range(1, 5) as $dayOfWeek) {
            OfficeSchedule::create([
                'office_id' => $office->id,
                'day_of_week' => $dayOfWeek,
                'is_closed' => false,
                'open_time' => '08:00',
                'close_time' => '17:00',
            ]);
        }

        return $office;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTicket(User $client, UniversityService $service, array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $service->office_id,
            'service_id' => $service->id,
            'origin_office_id' => $service->office_id,
            'current_office_id' => $service->office_id,
            'title' => 'Enrollment record request',
            'description' => 'I need a copy of my enrollment record.',
            'status' => 'submitted',
        ], $overrides));
    }
}
