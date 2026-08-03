<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Evaluation policy surface:
 *   submit, viewResults, viewAny, view, create, update, delete.
 *
 * Submitting is a client ability (evaluations.submit); viewing results
 * is system-admin only (evaluations.results.view). Clients may view
 * their own evaluation. System admins pass every ability through the
 * AppServiceProvider Gate::before override.
 */
class EvaluationPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_submit_requires_the_evaluations_submit_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('client'))->allows('submit', TicketEvaluation::class));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('submit', TicketEvaluation::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('submit', TicketEvaluation::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('submit', TicketEvaluation::class));
    }

    public function test_view_results_and_view_any_require_the_results_view_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('viewResults', TicketEvaluation::class));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('viewAny', TicketEvaluation::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('viewResults', TicketEvaluation::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('viewAny', TicketEvaluation::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('viewAny', TicketEvaluation::class));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('viewAny', TicketEvaluation::class));
    }

    public function test_view_allows_owning_clients_and_results_viewers(): void
    {
        $client = $this->user('client');
        $otherClient = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);
        $evaluation = $this->createEvaluation($ticket, $client);

        $this->assertTrue(Gate::forUser($client)->allows('view', $evaluation));
        $this->assertFalse(Gate::forUser($otherClient)->allows('view', $evaluation));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('view', $evaluation));
    }

    public function test_create_requires_the_submit_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('client'))->allows('create', TicketEvaluation::class));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('create', TicketEvaluation::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('create', TicketEvaluation::class));
    }

    public function test_update_requires_the_results_view_permission(): void
    {
        $client = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);
        $evaluation = $this->createEvaluation($ticket, $client);

        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('update', $evaluation));
        $this->assertFalse(Gate::forUser($client)->allows('update', $evaluation));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('update', $evaluation));
    }

    public function test_delete_is_denied_for_everyone_except_the_system_admin_override(): void
    {
        $client = $this->user('client');
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);
        $evaluation = $this->createEvaluation($ticket, $client);

        $this->assertFalse(Gate::forUser($client)->allows('delete', $evaluation));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('delete', $evaluation));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('delete', $evaluation));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('delete', $evaluation));
    }

    // ── Fixtures ───────────────────────────────────────────────────────

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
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

    private function createTicket(User $client, Service $service): Ticket
    {
        return Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $service->office_id,
            'service_id' => $service->id,
            'origin_office_id' => $service->office_id,
            'current_office_id' => $service->office_id,
            'title' => 'Sample ticket',
            'description' => 'Sample description.',
            'status' => 'waiting_for_evaluation',
        ]);
    }

    private function createEvaluation(Ticket $ticket, User $client): TicketEvaluation
    {
        $template = EvaluationTemplate::create([
            'office_id' => $ticket->office_id,
            'name' => 'Default Template',
            'active' => true,
        ]);

        return TicketEvaluation::create([
            'ticket_id' => $ticket->id,
            'client_id' => $client->id,
            'template_id' => $template->id,
            'submitted_at' => now(),
        ]);
    }
}
