<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_any_is_allowed_for_every_authenticated_role_and_denied_for_guests(): void
    {
        foreach (['system_admin', 'office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertTrue(
                Gate::forUser($user)->allows('viewAny', Ticket::class),
                "Role [{$role}] should be allowed to viewAny tickets."
            );
        }

        $this->assertFalse(
            Gate::allows('viewAny', Ticket::class),
            'Unauthenticated guests must not viewAny tickets.'
        );
    }

    public function test_view_lets_clients_only_see_their_own_ticket_and_staff_see_any(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $otherClient = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $this->assertTrue(
            Gate::forUser($client)->allows('view', $ticket),
            'Owner client should be allowed to view their own ticket.'
        );
        $this->assertFalse(
            Gate::forUser($otherClient)->allows('view', $ticket),
            'Other clients must not view another client\'s ticket.'
        );

        foreach (['system_admin', 'office_admin', 'service_staff'] as $role) {
            $staff = User::factory()->create(['role' => $role]);
            $this->assertTrue(
                Gate::forUser($staff)->allows('view', $ticket),
                "Role [{$role}] should be allowed to view any ticket."
            );
        }
    }

    public function test_create_is_allowed_for_clients_and_denied_for_guests(): void
    {
        // Only the client role holds tickets.create. system_admin passes via
        // the Gate::before superuser grant; office/staff roles do not create
        // tickets directly.
        $client = User::factory()->create(['role' => 'client']);
        $this->assertTrue(
            Gate::forUser($client)->allows('create', Ticket::class),
            'Clients should be allowed to create tickets.'
        );

        foreach (['office_admin', 'service_staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('create', Ticket::class),
                "Role [{$role}] must not create tickets."
            );
        }

        $this->assertFalse(
            Gate::allows('create', Ticket::class),
            'Unauthenticated guests must not create tickets.'
        );
    }

    public function test_update_is_allowed_for_staff_and_admins_but_not_for_clients(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $this->assertFalse(
            Gate::forUser($client)->allows('update', $ticket),
            'Clients must not update tickets.'
        );

        // office_admin holds tickets.open; system_admin passes via Gate::before.
        foreach (['system_admin', 'office_admin'] as $role) {
            $staff = User::factory()->create(['role' => $role]);
            $this->assertTrue(
                Gate::forUser($staff)->allows('update', $ticket),
                "Role [{$role}] should be allowed to update tickets."
            );
        }

        // service_staff lacks tickets.open.
        $staff = User::factory()->create(['role' => 'service_staff']);
        $this->assertFalse(
            Gate::forUser($staff)->allows('update', $ticket),
            'service_staff must not update tickets.'
        );
    }

    public function test_delete_is_allowed_only_for_system_admin(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $service = $this->createService();
        $ticket = $this->createTicket($client, $service);

        $this->assertFalse(
            Gate::forUser($client)->allows('delete', $ticket),
            'Clients must not delete tickets.'
        );

        foreach (['office_admin', 'service_staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('delete', $ticket),
                "Role [{$role}] must not delete tickets."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('delete', $ticket),
            'System admin must be allowed to delete tickets.'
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
            'description' => 'Sample description for policy testing.',
            'status' => 'submitted',
        ]);
    }
}
