<?php

namespace Tests\Feature\Transfer;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransferApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_office_admin_can_transfer_ticket_to_another_service(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $originService = $this->createService('Registrar', 'REG');
        $destinationService = $this->createService('Accounting', 'ACC');

        $ticket = $this->createTicket($client, $originService);

        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($originService->office);

        Sanctum::actingAs($officeAdmin);

        $response = $this->postJson("/api/office/tickets/{$ticket->id}/transfer", [
            'destination_service_id' => $destinationService->id,
            'transfer_reason' => 'Requires accounting verification.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.service.id', $destinationService->id)
            ->assertJsonPath('data.current_office.id', $destinationService->office_id);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'submitted',
            'service_id' => $destinationService->id,
            'office_id' => $destinationService->office_id,
            'current_office_id' => $destinationService->office_id,
            'transfer_count' => 1,
        ]);

        $this->assertDatabaseHas('ticket_transfers', [
            'ticket_id' => $ticket->id,
            'origin_service_id' => $originService->id,
            'destination_service_id' => $destinationService->id,
            'transferred_by' => $officeAdmin->id,
            'transfer_reason' => 'Requires accounting verification.',
        ]);
        
        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $ticket->id,
            'actor_id' => $officeAdmin->id,
            'action' => 'ticket.transferred',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $officeAdmin->id,
            'action' => 'ticket.transferred',
            'entity_type' => 'Ticket',
            'entity_id' => $ticket->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $client->id,
            'type' => 'ticket.transferred',
        ]);
    }

    public function test_transfer_requires_transfer_permission(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $originService = $this->createService('Registrar', 'REG');
        $destinationService = $this->createService('Accounting', 'ACC');
        $ticket = $this->createTicket($client, $originService);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($originService->office);

        Sanctum::actingAs($staff);

        $this->postJson("/api/office/tickets/{$ticket->id}/transfer", [
            'destination_service_id' => $destinationService->id,
            'transfer_reason' => 'Requires accounting verification.',
        ])->assertForbidden();
    }

    public function test_transfer_rejects_same_or_inactive_destination_service(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $originService = $this->createService('Registrar', 'REG');
        $inactiveDestination = $this->createService('Accounting', 'ACC', false);
        $ticket = $this->createTicket($client, $originService);
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($originService->office);

        Sanctum::actingAs($officeAdmin);

        $this->postJson("/api/office/tickets/{$ticket->id}/transfer", [
            'destination_service_id' => $originService->id,
            'transfer_reason' => 'Same service should not be accepted.',
        ])->assertUnprocessable();

        $this->postJson("/api/office/tickets/{$ticket->id}/transfer", [
            'destination_service_id' => $inactiveDestination->id,
            'transfer_reason' => 'Inactive service should not be accepted.',
        ])->assertUnprocessable();
    }

    public function test_transfer_history_is_accessible_to_participants(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $originService = $this->createService('Registrar', 'REG');
        $destinationService = $this->createService('Accounting', 'ACC');

        $ticket = $this->createTicket($client, $originService);

        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($originService->office);

        Sanctum::actingAs($officeAdmin);

        $this->postJson("/api/office/tickets/{$ticket->id}/transfer", [
            'destination_service_id' => $destinationService->id,
            'transfer_reason' => 'Transferring to accounting.',
        ])->assertOk();

        Sanctum::actingAs($client);

        $this->getJson("/api/tickets/{$ticket->id}/transfers")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.destination_service_id', $destinationService->id)
            ->assertJsonPath('data.0.origin_service.id', $originService->id);
    }

    private function createService(string $officeName, string $officeCode, bool $active = true): UniversityService
    {
        $office = Office::create([
            'name' => $officeName,
            'code' => $officeCode,
            'description' => "{$officeName} description.",
            'active' => true,
        ]);

        return UniversityService::create([
            'office_id' => $office->id,
            'name' => "{$officeName} Service",
            'description' => "Service handled by {$officeName}.",
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'active' => $active,
        ]);
    }

    private function createTicket(User $client, UniversityService $service): Ticket
    {
        return Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $service->office_id,
            'service_id' => $service->id,
            'origin_office_id' => $service->office_id,
            'current_office_id' => $service->office_id,
            'title' => 'Request',
            'description' => 'I need this.',
            'status' => 'submitted', // We start from submitted
        ]);
    }
}
