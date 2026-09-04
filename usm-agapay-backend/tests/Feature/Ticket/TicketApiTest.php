<?php

namespace Tests\Feature\Ticket;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationQuestion;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAssignment;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketApiTest extends TestCase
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

    public function test_client_can_create_ticket_with_arta_metric_and_activity(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();

        Sanctum::actingAs($client);

        $response = $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Enrollment record request',
            'description' => 'I need a copy of my enrollment record for scholarship processing.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.service.id', $service->id)
            ->assertJsonPath('data.current_office.id', $service->office_id)
            ->assertJsonPath('data.arta_metric.remaining_time', 72);

        $ticketId = $response->json('data.id');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticketId,
            'client_id' => $client->id,
            'service_id' => $service->id,
            'status' => 'submitted',
        ]);

        $this->assertDatabaseHas('arta_metrics', [
            'ticket_id' => $ticketId,
            'remaining_time' => 72,
            'breached' => false,
        ]);

        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $ticketId,
            'actor_id' => $client->id,
            'action' => 'ticket.created',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $client->id,
            'action' => 'ticket.created',
            'entity_type' => 'Ticket',
            'entity_id' => $ticketId,
        ]);
    }

    public function test_ticket_creation_is_service_first_and_blocks_active_ticket_spam(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();

        Sanctum::actingAs($client);

        $this->postJson('/api/tickets', [
            'office_id' => $service->office_id,
            'service_id' => $service->id,
            'title' => 'Enrollment record request',
            'description' => 'I need a copy of my enrollment record for scholarship processing.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('office_id');

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Enrollment record request',
            'description' => 'I need a copy of my enrollment record for scholarship processing.',
        ])->assertCreated();

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Second request',
            'description' => 'I need to create another request before the previous one is finished.',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.ticket.0', 'You already have an active ticket. Please wait until it is completed and submit the required evaluation before creating a new ticket.');
    }

    public function test_staff_cannot_create_client_tickets(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'service_staff']));

        $this->postJson('/api/tickets', [
            'service_id' => $this->createService()->id,
            'title' => 'Enrollment record request',
            'description' => 'I need a copy of my enrollment record.',
        ])->assertForbidden();
    }

    public function test_pending_evaluation_blocks_new_ticket_creation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $this->createTicket($client, $service, ['status' => 'resolved']);

        Sanctum::actingAs($client);

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Another request',
            'description' => 'I need to create another service request.',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.ticket.0', 'You already have an active ticket. Please wait until it is completed and submit the required evaluation before creating a new ticket.');
    }

    public function test_ticket_list_is_scoped_to_the_authenticated_role(): void
    {
        $clientA = User::factory()->create(['role' => 'client']);
        $clientB = User::factory()->create(['role' => 'client']);
        $serviceA = $this->createService('Registrar', 'REG');
        $serviceB = $this->createService('Other Office', 'OTH');
        $ticketA = $this->createTicket($clientA, $serviceA);
        $ticketB = $this->createTicket($clientB, $serviceB);

        Sanctum::actingAs($clientA);
        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ticketA->id);

        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($serviceB->office);
        TicketAssignment::create([
            'ticket_id' => $ticketB->id,
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        Sanctum::actingAs($staff);
        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ticketB->id);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));
        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_ticket_detail_does_not_leak_other_users_or_offices(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $otherClient = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($owner, $service);

        Sanctum::actingAs($otherClient);
        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertNotFound();

        $otherOfficeStaff = User::factory()->create(['role' => 'service_staff']);
        $otherOfficeStaff->offices()->attach($this->createOffice('Other Office', 'OTH'));

        Sanctum::actingAs($otherOfficeStaff);
        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertNotFound();

        $officeStaff = User::factory()->create(['role' => 'service_staff']);
        $officeStaff->offices()->attach($service->office);
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $officeStaff->id,
            'assigned_by' => $officeStaff->id,
            'assigned_at' => now(),
        ]);

        Sanctum::actingAs($officeStaff);
        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id);
    }

    public function test_office_admin_can_open_submitted_ticket_from_assigned_office(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($service->office);

        Sanctum::actingAs($admin);

        $this->postJson("/api/tickets/{$ticket->id}/open", [
            'note' => 'I will open this request.',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.status', 'open');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'open',
        ]);

        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $ticket->id,
            'actor_id' => $admin->id,
            'action' => 'ticket.opened',
        ]);

        $this->getJson('/api/tickets?status=open')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ticket->id);
    }

    public function test_office_admin_cannot_open_ticket_from_unassigned_office(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService('Registrar', 'REG');
        $ticket = $this->createTicket($client, $service);
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($this->createOffice('Other Office', 'OTH'));

        Sanctum::actingAs($admin);

        $this->postJson("/api/tickets/{$ticket->id}/open")
            ->assertNotFound();
    }

    public function test_clients_cannot_open_tickets(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        Sanctum::actingAs($client);

        $this->postJson("/api/tickets/{$ticket->id}/open")
            ->assertForbidden();
    }

    public function test_opening_non_submitted_ticket_returns_conflict(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, ['status' => 'in_progress']);
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($service->office);

        Sanctum::actingAs($admin);

        $this->postJson("/api/tickets/{$ticket->id}/open")
            ->assertConflict()
            ->assertJsonPath('message', 'Only submitted tickets can be opened.');
    }

    public function test_ticket_index_rejects_unsupported_status_filters(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $this->getJson('/api/tickets?status=invalid_status')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_system_admin_can_comment_on_closed_ticket_but_staff_cannot(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, ['status' => 'closed']);

        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($service->office);
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);
        Sanctum::actingAs($staff);

        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'Blocked attempt.',
        ])->assertConflict();

        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'System admin follow-up note.',
        ])
            ->assertOk()
            ->assertJsonPath('data.comments.0.body', 'System admin follow-up note.');

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id' => $ticket->id,
            'body' => 'System admin follow-up note.',
        ]);
    }

    public function test_staff_can_process_discuss_attach_and_resolve_ticket(): void
    {
        Storage::fake(config('filesystems.default'));

        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $destinationService = $this->createService('Accounting', 'ACC');
        $destinationOffice = $destinationService->office;
        $ticket = $this->createTicket($client, $service, ['status' => 'submitted']);

        // Transfer requires office_admin (per V6 §10) and happens while the ticket is submitted.
        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($service->office);
        Sanctum::actingAs($admin);

        $this->postJson("/api/office/tickets/{$ticket->id}/transfer", [
            'destination_service_id' => $destinationService->id,
            'transfer_reason' => 'Accounting must verify the payment record first.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.current_office.id', $destinationOffice->id)
            ->assertJsonPath('data.transfer_count', 1);

        $destinationStaff = User::factory()->create(['role' => 'service_staff']);
        $destinationStaff->offices()->attach($destinationOffice);

        $destinationAdmin = User::factory()->create(['role' => 'office_admin']);
        $destinationAdmin->offices()->attach($destinationOffice);
        Sanctum::actingAs($destinationAdmin);
        
        $this->postJson("/api/tickets/{$ticket->id}/open")->assertOk();
        $this->postJson("/api/office/tickets/{$ticket->id}/assign", [
            'staff_id' => $destinationStaff->id,
        ])->assertOk();

        Sanctum::actingAs($destinationStaff);

        $this->postJson("/api/tickets/{$ticket->id}/comments", [
            'body' => 'Please attach a clear copy of your valid ID.',
        ])
            ->assertOk()
            ->assertJsonPath('data.comments.0.body', 'Please attach a clear copy of your valid ID.');

        $this->post("/api/tickets/{$ticket->id}/attachments", [
            'files' => [
                UploadedFile::fake()->image('valid-id.jpg'),
            ],
        ])->assertOk()
            ->assertJsonPath('data.attachments.0.original_name', 'valid-id.jpg')
            ->assertJsonPath('data.attachments.0.user.id', $destinationStaff->id)
            ->assertJsonPath('data.attachments.0.user.name', $destinationStaff->name)
            ->assertJsonPath('data.attachments.0.user.role', $destinationStaff->role);

        $this->postJson("/api/tickets/{$ticket->id}/resolve", [
            'resolution_note' => 'The request is complete.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'waiting_for_evaluation')
            ->assertJsonPath('data.resolution_note', 'The request is complete.');


        $this->assertDatabaseHas('ticket_transfers', [
            'ticket_id' => $ticket->id,
            'origin_office_id' => $service->office_id,
            'destination_office_id' => $destinationOffice->id,
        ]);

        $this->assertDatabaseHas('ticket_attachments', [
            'ticket_id' => $ticket->id,
            'original_name' => 'valid-id.jpg',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $destinationStaff->id,
            'action' => 'ticket.resolved',
            'entity_type' => 'Ticket',
            'entity_id' => $ticket->id,
        ]);
    }

    public function test_resolved_ticket_must_be_evaluated_before_client_can_create_another_ticket(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $template = EvaluationTemplate::create([
            'office_id' => $service->office_id,
            'name' => 'Default Service Evaluation',
            'active' => true,
        ]);
        $question = EvaluationQuestion::create([
            'template_id' => $template->id,
            'question_text' => 'How satisfied are you with the service?',
            'question_type' => 'five_star',
            'sort_order' => 1,
            'required' => true,
        ]);
        $service->update(['evaluation_template_id' => $template->id]);
        $ticket = $this->createTicket($client, $service, ['status' => 'waiting_for_evaluation']);

        Sanctum::actingAs($client);

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Another request',
            'description' => 'I need to create another service request.',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.ticket.0', 'You already have an active ticket. Please wait until it is completed and submit the required evaluation before creating a new ticket.');

        $this->postJson('/api/evaluations', [
            'ticket_id' => $ticket->id,
            'answers' => [
                (string) $question->id => 5,
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.ticket_id', $ticket->id);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'closed',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $client->id,
            'action' => 'ticket.evaluation_submitted',
            'entity_type' => 'Ticket',
            'entity_id' => $ticket->id,
        ]);

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Another request',
            'description' => 'I can now create another service request.',
        ])->assertCreated();
    }

    public function test_client_can_fetch_resolved_ticket_evaluation_template(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $template = EvaluationTemplate::create([
            'office_id' => $service->office_id,
            'name' => 'Resolved Ticket Evaluation',
            'active' => true,
        ]);
        $question = EvaluationQuestion::create([
            'template_id' => $template->id,
            'question_text' => 'Rate the service quality.',
            'question_type' => 'five_star',
            'sort_order' => 1,
            'required' => true,
        ]);
        $service->update(['evaluation_template_id' => $template->id]);
        $ticket = $this->createTicket($client, $service, ['status' => 'waiting_for_evaluation']);

        Sanctum::actingAs($client);

        $this->getJson("/api/tickets/{$ticket->id}/evaluation-template")
            ->assertOk()
            ->assertJsonPath('data.id', $template->id)
            ->assertJsonPath('data.questions.0.id', $question->id)
            ->assertJsonPath('data.questions.0.question_type', 'five_star');
    }

    public function test_user_can_download_authorized_ticket_attachment(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        
        $ticket = $this->createTicket($client, $service, [
            'status' => 'submitted',
        ]);
        
        Storage::fake(config('filesystems.default'));
        $file = UploadedFile::fake()->create('document.pdf', 100);
        $path = Storage::disk(config('filesystems.default'))->putFileAs("ticket-attachments/{$ticket->id}", $file, 'document.pdf');
        
        $attachment = $ticket->attachments()->create([
            'user_id' => $client->id,
            'filename' => 'document.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100 * 1024,
            'path' => $path,
        ]);
        
        // Authorized client can download
        Sanctum::actingAs($client);
        $this->get("/api/tickets/{$ticket->id}/attachments/{$attachment->id}/download", ['Accept' => 'application/json'])
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=document.pdf');
            
        // Unauthorized other client cannot download
        $otherClient = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($otherClient);
        $this->get("/api/tickets/{$ticket->id}/attachments/{$attachment->id}/download", ['Accept' => 'application/json'])
            ->assertStatus(403);
    }

    public function test_download_returns_404_if_file_missing_from_storage(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        
        $ticket = $this->createTicket($client, $service, [
            'status' => 'submitted',
        ]);
        
        Storage::fake(config('filesystems.default'));
        
        $attachment = $ticket->attachments()->create([
            'user_id' => $client->id,
            'filename' => 'document.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100 * 1024,
            'path' => "ticket-attachments/{$ticket->id}/document.pdf",
        ]);
        
        Sanctum::actingAs($client);
        $this->get("/api/tickets/{$ticket->id}/attachments/{$attachment->id}/download", ['Accept' => 'application/json'])
            ->assertStatus(404);
    }

    public function test_download_unauthenticated_requests_are_rejected(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        
        $ticket = $this->createTicket($client, $service, [
            'status' => 'submitted',
        ]);
        
        Storage::fake(config('filesystems.default'));
        $file = UploadedFile::fake()->create('document.pdf', 100);
        $path = Storage::disk(config('filesystems.default'))->putFileAs("ticket-attachments/{$ticket->id}", $file, 'document.pdf');
        
        $attachment = $ticket->attachments()->create([
            'user_id' => $client->id,
            'filename' => 'document.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100 * 1024,
            'path' => $path,
        ]);
        
        $this->get("/api/tickets/{$ticket->id}/attachments/{$attachment->id}/download", ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    // ── Office-hours enforcement ──────────────────────────────────────

    public function test_client_cannot_create_ticket_when_office_is_closed(): void
    {
        $office = Office::create([
            'name' => 'Closed Office',
            'code' => 'CLS',
            'description' => 'Always closed.',
            'active' => true,
        ]);

        OfficeSchedule::create([
            'office_id' => $office->id,
            'day_of_week' => (int) now()->dayOfWeek,
            'is_closed' => true,
            'open_time' => null,
            'close_time' => null,
        ]);

        $service = UniversityService::create([
            'office_id' => $office->id,
            'name' => 'Closed Office Service',
            'description' => 'Service in a closed office.',
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'active' => true,
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Test ticket for closed office',
            'description' => 'This should be blocked because office is closed.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('office');
    }

    public function test_office_admin_cannot_open_ticket_when_office_is_closed(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        // Mark today as closed
        OfficeSchedule::where('office_id', $service->office_id)
            ->where('day_of_week', (int) now()->dayOfWeek)
            ->update(['is_closed' => true]);

        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($service->office);

        Sanctum::actingAs($admin);

        $this->postJson("/api/tickets/{$ticket->id}/open", [
            'note' => 'Attempting to open while closed.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('office');
    }

    public function test_system_admin_can_open_ticket_even_when_office_is_closed(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        // Mark today as closed
        OfficeSchedule::where('office_id', $service->office_id)
            ->where('day_of_week', (int) now()->dayOfWeek)
            ->update(['is_closed' => true]);

        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $this->postJson("/api/tickets/{$ticket->id}/open")
            ->assertOk()
            ->assertJsonPath('data.status', 'open');
    }

    public function test_office_admin_cannot_accept_ticket_when_office_is_closed(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, ['status' => 'open']);

        OfficeSchedule::where('office_id', $service->office_id)
            ->where('day_of_week', (int) now()->dayOfWeek)
            ->update(['is_closed' => true]);

        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($service->office);

        $ticket->assignment()->create([
            'staff_id' => $admin->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->postJson("/api/tickets/{$ticket->id}/accept")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('office');
    }

    public function test_office_admin_cannot_resolve_ticket_when_office_is_closed(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service, ['status' => 'in_progress']);

        OfficeSchedule::where('office_id', $service->office_id)
            ->where('day_of_week', (int) now()->dayOfWeek)
            ->update(['is_closed' => true]);

        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($service->office);

        $ticket->assignment()->create([
            'staff_id' => $staff->id,
            'assigned_by' => $staff->id,
            'assigned_at' => now(),
        ]);

        Sanctum::actingAs($staff);

        $this->postJson("/api/tickets/{$ticket->id}/resolve", [
            'resolution_note' => 'Resolving while closed should be blocked.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('office');
    }

    public function test_office_admin_can_cancel_ticket_when_office_is_closed(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        OfficeSchedule::where('office_id', $service->office_id)
            ->where('day_of_week', (int) now()->dayOfWeek)
            ->update(['is_closed' => true]);

        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($service->office);

        Sanctum::actingAs($admin);

        $this->postJson("/api/tickets/{$ticket->id}/cancel", [
            'reason' => 'Cancelling while closed.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled_by_office');
    }

    public function test_client_can_cancel_own_ticket_even_when_office_is_closed(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        OfficeSchedule::where('office_id', $service->office_id)
            ->where('day_of_week', (int) now()->dayOfWeek)
            ->update(['is_closed' => true]);

        Sanctum::actingAs($client);

        $this->postJson("/api/tickets/{$ticket->id}/cancel", [
            'reason' => 'Changed my mind.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled_by_client');
    }

    public function test_office_admin_can_transfer_ticket_when_source_office_is_closed(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $destinationService = $this->createService('Accounting', 'ACC');
        $ticket = $this->createTicket($client, $service);

        OfficeSchedule::where('office_id', $service->office_id)
            ->where('day_of_week', (int) now()->dayOfWeek)
            ->update(['is_closed' => true]);

        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($service->office);

        Sanctum::actingAs($admin);

        $this->postJson("/api/office/tickets/{$ticket->id}/transfer", [
            'destination_service_id' => $destinationService->id,
            'transfer_reason' => 'Transferring while the source office is closed.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.current_office.id', $destinationService->office_id);
    }

    public function test_office_admin_cannot_transfer_ticket_when_destination_office_is_closed(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $destinationService = $this->createService('Accounting', 'ACC');
        $ticket = $this->createTicket($client, $service);

        OfficeSchedule::where('office_id', $destinationService->office_id)
            ->where('day_of_week', (int) now()->dayOfWeek)
            ->update(['is_closed' => true]);

        $admin = User::factory()->create(['role' => 'office_admin']);
        $admin->offices()->attach($service->office);

        Sanctum::actingAs($admin);

        $this->postJson("/api/office/tickets/{$ticket->id}/transfer", [
            'destination_service_id' => $destinationService->id,
            'transfer_reason' => 'Transferring into a closed office.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('office');
    }

    public function test_outside_business_hours_blocks_client_ticket_creation(): void
    {
        Carbon::setTestNow(Carbon::parse('Monday 2026-06-15 23:00:00'));    // PH 07:00 AM (before open)

        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();

        Sanctum::actingAs($client);

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Early morning ticket request',
            'description' => 'This should be blocked because office opens at 8 AM PH time.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('office');
    }

    public function test_inside_business_hours_allows_client_ticket_creation(): void
    {
        Carbon::setTestNow(Carbon::parse('Monday 2026-06-15 01:30:00'));    // PH 09:30 AM

        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();

        Sanctum::actingAs($client);

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'title' => 'Morning ticket request',
            'description' => 'This should succeed because office is open.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted');
    }

    private function createService(string $officeName = 'Registrar', string $officeCode = 'REG', array $overrides = []): UniversityService
    {
        $office = $this->createOffice($officeName, $officeCode);

        return UniversityService::create(array_merge([
            'office_id' => $office->id,
            'name' => "{$officeName} Service",
            'description' => "Service handled by {$officeName}.",
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'active' => true,
        ], $overrides));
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
