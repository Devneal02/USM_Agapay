<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Evaluation\Models\TicketEvaluation;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class EvaluationPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_any_is_allowed_only_for_system_admin(): void
    {
        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('viewAny', TicketEvaluation::class),
                "Role [{$role}] must not viewAny evaluations."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('viewAny', TicketEvaluation::class),
            'System admin should be allowed to viewAny evaluations.'
        );

        $this->assertFalse(
            Gate::allows('viewAny', TicketEvaluation::class),
            'Unauthenticated guests must not viewAny evaluations.'
        );
    }

    public function test_view_lets_clients_only_see_their_own_evaluation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $otherClient = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);
        $evaluation = $this->createEvaluation($ticket, $client);

        $this->assertTrue(
            Gate::forUser($client)->allows('view', $evaluation),
            'Owner client should be allowed to view their own evaluation.'
        );
        $this->assertFalse(
            Gate::forUser($otherClient)->allows('view', $evaluation),
            'Other clients must not view another client\'s evaluation.'
        );

        // system_admin holds evaluations.results.view (and bypasses via
        // Gate::before); office/staff roles have no results permission.
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('view', $evaluation),
            'System admin should be allowed to view any evaluation.'
        );

        foreach (['office_admin', 'service_staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('view', $evaluation),
                "Role [{$role}] must not view evaluations."
            );
        }
    }

    public function test_create_is_allowed_for_clients_and_denied_for_guests(): void
    {
        // Only clients hold evaluations.submit; system_admin bypasses via
        // Gate::before.
        $client = User::factory()->create(['role' => 'client']);
        $this->assertTrue(
            Gate::forUser($client)->allows('create', TicketEvaluation::class),
            'Clients should be allowed to create evaluations.'
        );

        foreach (['office_admin', 'service_staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('create', TicketEvaluation::class),
                "Role [{$role}] must not create evaluations."
            );
        }

        $this->assertFalse(
            Gate::allows('create', TicketEvaluation::class),
            'Unauthenticated guests must not create evaluations.'
        );
    }

    public function test_update_is_allowed_only_for_system_admin(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);
        $evaluation = $this->createEvaluation($ticket, $client);

        $this->assertFalse(
            Gate::forUser($client)->allows('update', $evaluation),
            'Clients must not update evaluations.'
        );

        foreach (['office_admin', 'service_staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('update', $evaluation),
                "Role [{$role}] must not update evaluations."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('update', $evaluation),
            'System admin should be allowed to update evaluations.'
        );
    }

    public function test_delete_is_allowed_only_for_system_admin(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);
        $evaluation = $this->createEvaluation($ticket, $client);

        $this->assertFalse(
            Gate::forUser($client)->allows('delete', $evaluation),
            'Clients must not delete evaluations.'
        );

        foreach (['office_admin', 'service_staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('delete', $evaluation),
                "Role [{$role}] must not delete evaluations."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('delete', $evaluation),
            'System admin should be allowed to delete evaluations.'
        );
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
            'answers' => ['q1' => 5],
            'submitted_at' => now(),
        ]);
    }
}
