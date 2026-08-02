<?php

namespace Tests\Unit\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\AuthorizationService;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Office\Services\OfficeScheduleService;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAssignment;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthorizationServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthorizationService $authService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        Carbon::setTestNow(Carbon::parse('Monday 2026-06-15 02:00:00')); // PH 10:00 AM

        $this->app->bind(AuthorizationService::class, function ($app) {
            return new AuthorizationService(
                $app->make(OfficeScheduleService::class),
            );
        });

        $this->authService = $this->app->make(AuthorizationService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ── System Admin Bypass ──────────────────────────────────────────

    public function test_system_admin_bypasses_all_checks(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        $result = $this->authService->can($admin, 'tickets.assign');

        $this->assertTrue($result->allowed);
        $this->assertArrayHasKey('bypass', $result->context);
        $this->assertEquals('system_admin', $result->context['bypass']);
    }

    // ── Permission Denied ────────────────────────────────────────────

    public function test_user_without_permission_is_denied(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $result = $this->authService->can($client, 'tickets.assign');

        $this->assertFalse($result->allowed);
        $this->assertEquals('permission_denied', $result->reason);
    }

    // ── tickets.view ─────────────────────────────────────────────────

    public function test_client_can_view_own_ticket(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('tickets.view');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $result = $this->authService->can($client, 'tickets.view', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_client_cannot_view_other_clients_ticket(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('tickets.view');
        $otherClient = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($otherClient, $service);

        $result = $this->authService->can($client, 'tickets.view', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('not_ticket_owner', $result->reason);
    }

    public function test_staff_can_view_any_ticket_in_office(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.view');
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service);

        $result = $this->authService->can($staff, 'tickets.view', $ticket);

        $this->assertTrue($result->allowed);
    }

    // ── tickets.create ───────────────────────────────────────────────

    public function test_client_can_create_ticket(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('tickets.create');

        $result = $this->authService->can($client, 'tickets.create');

        $this->assertTrue($result->allowed);
    }

    public function test_staff_cannot_create_ticket(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.create');

        $result = $this->authService->can($staff, 'tickets.create');

        $this->assertFalse($result->allowed);
        $this->assertEquals('only_clients_can_create_tickets', $result->reason);
    }

    // ── tickets.open ─────────────────────────────────────────────────

    public function test_office_admin_can_open_ticket_in_their_office(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.open');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'submitted']);

        $result = $this->authService->can($admin, 'tickets.open', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_office_admin_cannot_open_ticket_in_other_office(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.open');
        $service = $this->createService();
        $otherService = $this->createService('Accounting', 'ACC');
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $otherService, ['status' => 'submitted']);

        $result = $this->authService->can($admin, 'tickets.open', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('office_mismatch', $result->reason);
    }

    public function test_cannot_open_non_submitted_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.open');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);

        $result = $this->authService->can($admin, 'tickets.open', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('invalid_status', $result->reason);
    }

    // ── tickets.assign ───────────────────────────────────────────────

    public function test_office_admin_can_assign_ticket_in_their_office(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.assign');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);

        $result = $this->authService->can($admin, 'tickets.assign', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_cannot_assign_already_assigned_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.assign');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($service->office_id);
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $result = $this->authService->can($admin, 'tickets.assign', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('already_assigned', $result->reason);
    }

    public function test_cannot_assign_in_progress_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.assign');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'in_progress']);

        $result = $this->authService->can($admin, 'tickets.assign', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('invalid_status', $result->reason);
    }

    // ── tickets.transfer ─────────────────────────────────────────────

    public function test_office_admin_can_transfer_ticket_in_their_office(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.transfer');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);

        $result = $this->authService->can($admin, 'tickets.transfer', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_cannot_transfer_resolved_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.transfer');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'resolved']);

        $result = $this->authService->can($admin, 'tickets.transfer', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('invalid_status', $result->reason);
    }

    // ── tickets.resolve ──────────────────────────────────────────────

    public function test_assigned_staff_can_resolve_ticket(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.resolve');
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'in_progress']);
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $result = $this->authService->can($staff, 'tickets.resolve', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_non_assigned_staff_cannot_resolve_ticket(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.resolve');
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'in_progress']);
        $otherStaff = User::factory()->create(['role' => 'service_staff']);
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $otherStaff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $result = $this->authService->can($staff, 'tickets.resolve', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('not_assigned_staff', $result->reason);
    }

    public function test_cannot_resolve_non_in_progress_ticket(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.resolve');
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $result = $this->authService->can($staff, 'tickets.resolve', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('invalid_status', $result->reason);
    }

    // ── tickets.cancel ───────────────────────────────────────────────

    public function test_client_can_cancel_own_ticket(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('tickets.cancel');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, ['status' => 'submitted']);

        $result = $this->authService->can($client, 'tickets.cancel', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_client_cannot_cancel_other_clients_ticket(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('tickets.cancel');
        $otherClient = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($otherClient, $service, ['status' => 'submitted']);

        $result = $this->authService->can($client, 'tickets.cancel', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('not_ticket_owner', $result->reason);
    }

    public function test_office_admin_can_cancel_ticket_in_their_office(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.cancel');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'in_progress']);

        $result = $this->authService->can($admin, 'tickets.cancel', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_cannot_cancel_closed_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.cancel');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'closed']);

        $result = $this->authService->can($admin, 'tickets.cancel', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('invalid_status', $result->reason);
    }

    // ── tickets.comment ──────────────────────────────────────────────

    public function test_office_admin_can_comment_on_non_closed_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.comment');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);

        $result = $this->authService->can($admin, 'tickets.comment', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_service_staff_must_be_assigned_to_comment(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.comment');
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);

        $result = $this->authService->can($staff, 'tickets.comment', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('not_assigned_staff', $result->reason);
    }

    public function test_assigned_staff_can_comment_on_submitted_ticket(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.comment');
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $result = $this->authService->can($staff, 'tickets.comment', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_assigned_staff_can_comment_after_accepting(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.comment');
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'in_progress']);
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $result = $this->authService->can($staff, 'tickets.comment', $ticket);

        $this->assertTrue($result->allowed);
    }

    // ── tickets.evaluate ─────────────────────────────────────────────

    public function test_client_can_evaluate_resolved_ticket(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('tickets.evaluate');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, ['status' => 'waiting_for_evaluation']);

        $result = $this->authService->can($client, 'tickets.evaluate', $ticket);

        $this->assertTrue($result->allowed);
    }

    public function test_staff_cannot_evaluate_ticket(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('tickets.evaluate');
        $service = $this->createService();
        $staff->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'waiting_for_evaluation']);

        $result = $this->authService->can($staff, 'tickets.evaluate', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('only_clients_can_evaluate', $result->reason);
    }

    public function test_cannot_evaluate_non_waiting_ticket(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('tickets.evaluate');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, ['status' => 'in_progress']);

        $result = $this->authService->can($client, 'tickets.evaluate', $ticket);

        $this->assertFalse($result->allowed);
        $this->assertEquals('invalid_status', $result->reason);
    }

    // ── canAny (batch) ───────────────────────────────────────────────

    public function test_can_any_checks_multiple_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo(['tickets.open', 'tickets.assign', 'tickets.transfer']);
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);
        $client = User::factory()->create(['role' => 'client']);
        $ticket = $this->createTicket($client, $service, ['status' => 'submitted']);

        $results = $this->authService->canAny($admin, [
            'tickets.open',
            'tickets.assign',
            'tickets.transfer',
            'tickets.resolve',
        ], $ticket);

        $this->assertCount(4, $results);
        $this->assertTrue($results['tickets.open']->allowed); // open requires submitted status
        $this->assertTrue($results['tickets.assign']->allowed);
        $this->assertTrue($results['tickets.transfer']->allowed);
        $this->assertFalse($results['tickets.resolve']->allowed); // requires in_progress + assigned
    }

    // ── No resource (global checks) ──────────────────────────────────

    public function test_global_check_without_resource_passes_with_permission(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('tickets.assign');

        $result = $this->authService->can($admin, 'tickets.assign');

        $this->assertTrue($result->allowed);
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function createService(string $officeName = 'Registrar', string $officeCode = 'REG'): UniversityService
    {
        $office = $this->createOffice($officeName, $officeCode);

        return UniversityService::create([
            'office_id' => $office->id,
            'name' => "{$officeName} Service",
            'description' => "Service handled by {$officeName}.",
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

    // ── Office-specific authorization tests ─────────────────────────────

    public function test_office_admin_can_edit_office_they_manage(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('offices.edit');
        $office = $this->createOffice('Registrar', 'REG');
        $admin->offices()->attach($office);

        $result = $this->authService->can($admin, 'offices.edit', $office);

        $this->assertTrue($result->allowed);
    }

    public function test_offices_edit_permission_covers_all_offices(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('offices.edit');
        $office = $this->createOffice('Registrar', 'REG');

        $result = $this->authService->can($admin, 'offices.edit', $office);

        // canManageOffice() treats offices.edit as a global edit permission
        // (only system_admin holds it via the seeder), so office membership
        // is not required.
        $this->assertTrue($result->allowed);
    }

    public function test_office_admin_without_edit_permission_cannot_edit_office(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $admin = User::factory()->create(['role' => 'office_admin']);

        $result = $this->authService->can($admin, 'offices.edit', $office);

        $this->assertFalse($result->allowed);
        $this->assertEquals('permission_denied', $result->reason);
    }

    public function test_client_cannot_create_office(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('offices.create');

        $result = $this->authService->can($client, 'offices.create');

        $this->assertFalse($result->allowed);
        $this->assertEquals('clients_cannot_create_offices', $result->reason);
    }

    public function test_staff_can_view_schedules(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('offices.schedule.view');

        $result = $this->authService->can($staff, 'offices.schedule.view');

        $this->assertTrue($result->allowed);
    }

    public function test_client_cannot_view_schedules(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('offices.schedule.view');

        $result = $this->authService->can($client, 'offices.schedule.view');

        $this->assertFalse($result->allowed);
        $this->assertEquals('staff_only', $result->reason);
    }

    public function test_office_admin_can_edit_schedules(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('offices.schedule.edit');

        $result = $this->authService->can($admin, 'offices.schedule.edit');

        $this->assertTrue($result->allowed);
    }

    public function test_service_staff_can_edit_schedules(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('offices.schedule.edit');

        $result = $this->authService->can($staff, 'offices.schedule.edit');

        $this->assertTrue($result->allowed);
    }

    // ── Staff-specific authorization tests ──────────────────────────────

    public function test_staff_can_view_staff(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('office.staff.view');

        $result = $this->authService->can($staff, 'office.staff.view');

        $this->assertTrue($result->allowed);
    }

    public function test_client_cannot_view_staff(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('office.staff.view');

        $result = $this->authService->can($client, 'office.staff.view');

        $this->assertFalse($result->allowed);
        $this->assertEquals('staff_only', $result->reason);
    }

    public function test_office_admin_can_add_staff(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('office.staff.add');

        $result = $this->authService->can($admin, 'office.staff.add');

        $this->assertTrue($result->allowed);
    }

    public function test_service_staff_cannot_add_staff(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('office.staff.add');

        $result = $this->authService->can($staff, 'office.staff.add');

        $this->assertFalse($result->allowed);
        $this->assertEquals('office_admin_only', $result->reason);
    }

    // ── Service-specific authorization tests ────────────────────────────

    public function test_office_admin_can_edit_service_in_their_office(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('office.services.edit');
        $service = $this->createService();
        $admin->offices()->attach($service->office_id);

        $result = $this->authService->can($admin, 'office.services.edit', $service);

        $this->assertTrue($result->allowed);
    }

    public function test_office_admin_cannot_edit_service_in_other_office(): void
    {
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->givePermissionTo('office.services.edit');
        $service = $this->createService('Accounting', 'ACC');

        $result = $this->authService->can($admin, 'office.services.edit', $service);

        $this->assertFalse($result->allowed);
        $this->assertEquals('office_mismatch', $result->reason);
    }

    public function test_client_cannot_create_service(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('office.services.create');

        $result = $this->authService->can($client, 'office.services.create');

        $this->assertFalse($result->allowed);
        $this->assertEquals('clients_cannot_create_services', $result->reason);
    }

    // ── Evaluation-specific authorization tests ─────────────────────────

    public function test_client_can_submit_evaluation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('evaluations.submit');

        $result = $this->authService->can($client, 'evaluations.submit');

        $this->assertTrue($result->allowed);
    }

    public function test_staff_cannot_submit_evaluation(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('evaluations.submit');

        $result = $this->authService->can($staff, 'evaluations.submit');

        $this->assertFalse($result->allowed);
        $this->assertEquals('only_clients_can_submit_evaluations', $result->reason);
    }

    public function test_staff_can_view_evaluations(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('evaluations.view');

        $result = $this->authService->can($staff, 'evaluations.view');

        $this->assertTrue($result->allowed);
    }

    public function test_client_cannot_view_evaluation_templates(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('evaluations.view');

        $result = $this->authService->can($client, 'evaluations.view');

        $this->assertFalse($result->allowed);
        $this->assertEquals('clients_cannot_view_templates', $result->reason);
    }

    // ── Report-specific authorization tests ─────────────────────────────

    public function test_staff_can_view_reports(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('reports.view');

        $result = $this->authService->can($staff, 'reports.view');

        $this->assertTrue($result->allowed);
    }

    public function test_client_cannot_view_reports(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->givePermissionTo('reports.view');

        $result = $this->authService->can($client, 'reports.view');

        $this->assertFalse($result->allowed);
        $this->assertEquals('staff_only', $result->reason);
    }

    public function test_staff_can_export_reports(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('reports.export');

        $result = $this->authService->can($staff, 'reports.export');

        $this->assertTrue($result->allowed);
    }

    // ── Permission management tests ─────────────────────────────────────

    public function test_staff_can_view_permissions(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('permissions.view');

        $result = $this->authService->can($staff, 'permissions.view');

        $this->assertTrue($result->allowed);
    }

    public function test_staff_can_edit_permissions(): void
    {
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->givePermissionTo('permissions.edit');

        $result = $this->authService->can($staff, 'permissions.edit');

        $this->assertTrue($result->allowed);
    }
}
