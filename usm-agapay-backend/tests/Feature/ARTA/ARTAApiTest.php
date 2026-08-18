<?php

namespace Tests\Feature\ARTA;

use App\Domain\ARTA\Models\ARTAMetric;
use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ARTAApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_arta_index_shows_the_current_office_not_the_origin_office(): void
    {
        $originOffice = Office::create([
            'name' => 'Information and Communications Technology Office',
            'code' => 'ICTO',
            'description' => 'Seeded office used as the origin office.',
            'active' => true,
        ]);

        $currentOffice = Office::create([
            'name' => 'Research and Innovation Office',
            'code' => 'RIO',
            'description' => 'Newly created office used as the active office.',
            'active' => true,
        ]);

        $service = Service::create([
            'office_id' => $originOffice->id,
            'name' => 'System Feature Request',
            'description' => 'A seeded ICTO service.',
            'arta_classification' => 'highly_technical',
            'priority_level' => 'low',
            'active' => true,
        ]);

        $client = User::factory()->create(['role' => 'client']);
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');

        $ticket = Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $originOffice->id,
            'service_id' => $service->id,
            'origin_office_id' => $originOffice->id,
            'current_office_id' => $currentOffice->id,
            'title' => 'Request for system feature',
            'description' => 'Please process this request.',
            'status' => 'open',
        ]);

        ARTAMetric::create([
            'ticket_id' => $ticket->id,
            'start_date' => now()->toDateString(),
            'due_date' => now()->addDays(20)->toDateString(),
            'remaining_time' => 72,
            'breached' => false,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/arta?per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.ticket.current_office.name', $currentOffice->name);
    }
}
