<?php

namespace Tests\Unit;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeStat;
use App\Domain\Report\Services\OfficeScoreService;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfficeScoreServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_recalculate_uses_current_office_instead_of_origin_office(): void
    {
        $originOffice = Office::create([
            'name' => 'Information and Communications Technology Office',
            'code' => 'ICTO',
            'description' => 'Origin office.',
            'active' => true,
        ]);

        $currentOffice = Office::create([
            'name' => 'New Office',
            'code' => 'NEW',
            'description' => 'Current office.',
            'active' => true,
        ]);

        $service = Service::create([
            'office_id' => $originOffice->id,
            'name' => 'System Feature Request',
            'description' => 'Service description.',
            'arta_classification' => 'simple',
            'priority_level' => 'low',
            'active' => true,
        ]);

        $client = User::factory()->create(['role' => 'client']);

        Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $originOffice->id,
            'service_id' => $service->id,
            'origin_office_id' => $originOffice->id,
            'current_office_id' => $currentOffice->id,
            'title' => 'Ticket title',
            'description' => 'Ticket description.',
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        app(OfficeScoreService::class)->recalculate($currentOffice->id);

        $this->assertDatabaseHas('office_stats', [
            'office_id' => $currentOffice->id,
        ]);

        $this->assertDatabaseMissing('office_stats', [
            'office_id' => $originOffice->id,
        ]);

        $stat = OfficeStat::where('office_id', $currentOffice->id)->firstOrFail();
        $this->assertSame(100.0, (float) $stat->resolution_rate_percentage);
    }
}
