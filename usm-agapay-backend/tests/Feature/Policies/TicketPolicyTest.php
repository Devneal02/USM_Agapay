<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAssignment;
use App\Domain\Ticket\Models\TicketClaim;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Ticket policy surface:
 *   view, create, open, assign, transfer, resolve, cancel, comment,
 *   addAttachments, evaluate, downloadAttachment.
 *
 * No viewAny/update/delete abilities exist on TicketPolicy. Users are
 * created with a `role` column and the UserObserver auto-syncs the
 * Spatie role from RolePermissionSeeder. System admins pass every
 * ability through the AppServiceProvider Gate::before override.
 */
class TicketPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_view_requires_ownership_or_office_membership(): void
    {
        $client = $this->user('client');
        $otherClient = $this->user('client');
        $service = $this->createService();
        $otherOffice = $this->createOffice('ICT', 'ICT');
        $ticket = $this->createTicket($client, $service);

        // Owner client sees their own ticket.
        $this->assertTrue(Gate::forUser($client)->allows('view', $ticket));
        // Another client cannot.
        $this->assertFalse(Gate::forUser($otherClient)->allows('view', $ticket));
        // Staff of the ticket's current office can view.
        $this->assertTrue(Gate::forUser($this->user('service_staff', $service->office))->allows('view', $ticket));
        $this->assertTrue(Gate::forUser($this->user('office_admin', $service->office))->allows('view', $ticket));
        // Staff of another office cannot.
        $this->assertFalse(Gate::forUser($this->user('service_staff', $otherOffice))->allows('view', $ticket));
        $this->assertFalse(Gate::forUser($this->user('office_admin', $otherOffice))->allows('view', $ticket));
        // System admin bypasses via the global grant.
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('view', $ticket));
    }

    public function test_create_is_restricted_to_the_tickets_create_permission(): void
    {
        // Only clients hold tickets.create.
        $this->assertTrue(Gate::forUser($this->user('client'))->allows('create', Ticket::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('create', Ticket::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('create', Ticket::class));
        // System admin lacks tickets.create but passes via the global grant.
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('create', Ticket::class));
    }

    public function test_open_requires_office_membership_and_submitted_status(): void
    {
        $client = $this->user('client');
        $service = $this->createService();
        $otherOffice = $this->createOffice('ICT', 'ICT');
        $ticket = $this->createTicket($client, $service);

        $officeAdmin = $this->user('office_admin', $service->office);
        $this->assertTrue(Gate::forUser($officeAdmin)->allows('open', $ticket));

        $this->assertFalse(Gate::forUser($this->user('office_admin', $otherOffice))->allows('open', $ticket));
        $this->assertFalse(Gate::forUser($this->user('service_staff', $service->office))->allows('open', $ticket));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('open', $ticket));

        $resolved = $this->createTicket($client, $service, status: 'resolved');
        $this->assertFalse(Gate::forUser($officeAdmin)->allows('open', $resolved));
    }

    public function test_assign_requires_office_membership_and_an_unassigned_submitted_or_open_ticket(): void
    {
        $client = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $officeAdmin = $this->user('office_admin', $service->office);
        $this->assertTrue(Gate::forUser($officeAdmin)->allows('assign', $ticket));

        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('assign', $ticket));
        $this->assertFalse(Gate::forUser($this->user('service_staff', $service->office))->allows('assign', $ticket));

        $assigned = $this->createTicket($client, $service, status: 'open');
        $this->assignTicket($assigned, $this->user('service_staff', $service->office));
        $this->assertFalse(Gate::forUser($officeAdmin)->allows('assign', $assigned));

        $resolved = $this->createTicket($client, $service, status: 'resolved');
        $this->assertFalse(Gate::forUser($officeAdmin)->allows('assign', $resolved));
    }

    public function test_transfer_is_office_admin_only_and_not_allowed_on_terminal_tickets(): void
    {
        $client = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, status: 'in_progress');

        $officeAdmin = $this->user('office_admin', $service->office);
        $this->assertTrue(Gate::forUser($officeAdmin)->allows('transfer', $ticket));
        $this->assertFalse(Gate::forUser($this->user('service_staff', $service->office))->allows('transfer', $ticket));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('transfer', $ticket));

        $closed = $this->createTicket($client, $service, status: 'closed');
        $this->assertFalse(Gate::forUser($officeAdmin)->allows('transfer', $closed));
    }

    public function test_resolve_requires_an_assigned_staff_in_the_office_on_an_in_progress_ticket(): void
    {
        $client = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, status: 'in_progress');

        $assignedStaff = $this->user('service_staff', $service->office);
        $this->assignTicket($ticket, $assignedStaff);
        $this->assertTrue(Gate::forUser($assignedStaff)->allows('resolve', $ticket));

        $unassignedStaff = $this->user('service_staff', $service->office);
        $this->assertFalse(Gate::forUser($unassignedStaff)->allows('resolve', $ticket));
        // Office admins hold no tickets.resolve permission.
        $this->assertFalse(Gate::forUser($this->user('office_admin', $service->office))->allows('resolve', $ticket));

        $submitted = $this->createTicket($client, $service, status: 'submitted');
        $this->assignTicket($submitted, $assignedStaff);
        $this->assertFalse(Gate::forUser($assignedStaff)->allows('resolve', $submitted));
    }

    public function test_cancel_owners_may_always_cancel_but_staff_need_a_non_terminal_ticket(): void
    {
        $client = $this->user('client');
        $otherClient = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $this->assertTrue(Gate::forUser($client)->allows('cancel', $ticket));
        $this->assertFalse(Gate::forUser($otherClient)->allows('cancel', $ticket));

        // Owners bypass the terminal-status check.
        $closed = $this->createTicket($client, $service, status: 'closed');
        $this->assertTrue(Gate::forUser($client)->allows('cancel', $closed));

        $this->assertTrue(Gate::forUser($this->user('office_admin', $service->office))->allows('cancel', $ticket));
        $this->assertTrue(Gate::forUser($this->user('service_staff', $service->office))->allows('cancel', $ticket));
        $this->assertFalse(Gate::forUser($this->user('service_staff', $service->office))->allows('cancel', $closed));
    }

    public function test_comment_owners_are_blocked_when_terminal_and_staff_need_assignment_or_office_authority(): void
    {
        $client = $this->user('client');
        $otherClient = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, status: 'in_progress');

        // Owner comments on an open ticket.
        $this->assertTrue(Gate::forUser($client)->allows('comment', $ticket));
        // Owner cannot comment on a terminal ticket.
        $closed = $this->createTicket($client, $service, status: 'closed');
        $this->assertFalse(Gate::forUser($client)->allows('comment', $closed));
        // Other clients cannot comment.
        $this->assertFalse(Gate::forUser($otherClient)->allows('comment', $ticket));

        // Assigned staff of the office can comment.
        $assignedStaff = $this->user('service_staff', $service->office);
        $this->assignTicket($ticket, $assignedStaff);
        $this->assertTrue(Gate::forUser($assignedStaff)->allows('comment', $ticket));
        // Unassigned staff cannot.
        $this->assertFalse(Gate::forUser($this->user('service_staff', $service->office))->allows('comment', $ticket));
        // Office admin has office-wide authority via tickets.assign.
        $this->assertTrue(Gate::forUser($this->user('office_admin', $service->office))->allows('comment', $ticket));
    }

    public function test_add_attachments_delegates_to_comment(): void
    {
        $client = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $this->assertTrue(Gate::forUser($client)->allows('addAttachments', $ticket));

        $closed = $this->createTicket($client, $service, status: 'closed');
        $this->assertFalse(Gate::forUser($client)->allows('addAttachments', $closed));
    }

    public function test_evaluate_requires_an_owned_ticket_waiting_for_evaluation_without_an_existing_evaluation(): void
    {
        $client = $this->user('client');
        $otherClient = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, status: 'waiting_for_evaluation');

        $this->assertTrue(Gate::forUser($client)->allows('evaluate', $ticket));
        $this->assertFalse(Gate::forUser($otherClient)->allows('evaluate', $ticket));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('evaluate', $ticket));

        $alreadyEvaluated = $this->createTicket($client, $service, status: 'waiting_for_evaluation');
        $this->createEvaluation($alreadyEvaluated, $client);
        $this->assertFalse(Gate::forUser($client)->allows('evaluate', $alreadyEvaluated));

        $wrongStatus = $this->createTicket($client, $service, status: 'submitted');
        $this->assertFalse(Gate::forUser($client)->allows('evaluate', $wrongStatus));
    }

    public function test_download_attachment_allows_owner_and_staff_with_authority(): void
    {
        $client = $this->user('client');
        $otherClient = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $this->assertTrue(Gate::forUser($client)->allows('downloadAttachment', $ticket));
        $this->assertFalse(Gate::forUser($otherClient)->allows('downloadAttachment', $ticket));

        // Assigned staff can download.
        $assignedStaff = $this->user('service_staff', $service->office);
        $this->assignTicket($ticket, $assignedStaff);
        $this->assertTrue(Gate::forUser($assignedStaff)->allows('downloadAttachment', $ticket));
        // Unassigned/unclaimed staff cannot.
        $this->assertFalse(Gate::forUser($this->user('service_staff', $service->office))->allows('downloadAttachment', $ticket));
        // Office admin has office-wide authority.
        $this->assertTrue(Gate::forUser($this->user('office_admin', $service->office))->allows('downloadAttachment', $ticket));

        // A claiming staff (not assigned) may download.
        $claimingStaff = $this->user('service_staff', $service->office);
        TicketClaim::create([
            'ticket_id' => $ticket->id,
            'claimed_by' => $claimingStaff->id,
            'claimed_at' => now(),
        ]);
        $ticket->unsetRelation('claim');
        $this->assertTrue(Gate::forUser($claimingStaff)->allows('downloadAttachment', $ticket));
    }

    // ── Fixtures ───────────────────────────────────────────────────────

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

    private function createService(?Office $office = null): Service
    {
        $office ??= $this->createOffice();

        return Service::create([
            'office_id' => $office->id,
            'name' => "{$office->name} Service",
            'description' => "Service handled by {$office->name}.",
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'required_documents' => "Valid ID\nRequest form",
            'active' => true,
        ]);
    }

    private function createTicket(User $client, Service $service, string $status = 'submitted'): Ticket
    {
        return Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $service->office_id,
            'service_id' => $service->id,
            'origin_office_id' => $service->office_id,
            'current_office_id' => $service->office_id,
            'title' => 'Sample ticket',
            'description' => 'Sample description for policy testing.',
            'status' => $status,
        ]);
    }

    private function assignTicket(Ticket $ticket, User $staff): void
    {
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        $ticket->unsetRelation('assignment');
    }

    private function createEvaluation(Ticket $ticket, User $client): void
    {
        $template = EvaluationTemplate::create([
            'office_id' => $ticket->office_id,
            'name' => 'Default Template',
            'active' => true,
        ]);

        TicketEvaluation::create([
            'ticket_id' => $ticket->id,
            'client_id' => $client->id,
            'template_id' => $template->id,
            'submitted_at' => now(),
        ]);
    }
}
