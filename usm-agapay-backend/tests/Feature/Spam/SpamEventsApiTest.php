<?php

namespace Tests\Feature\Spam;

use App\Domain\Auth\Models\User;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service as UniversityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * HTTP-level test for the system-admin spam events listing endpoint
 * (V6 §15).
 */
class SpamEventsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_admin_can_list_spam_events(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $client = User::factory()->create(['role' => 'client']);

        DB::table('spam_events')->insert([
            [
                'user_id' => $client->id,
                'event_type' => 'duplicate',
                'spam_score_delta' => 20,
                'metadata' => json_encode(['rate' => 0, 'duplicate' => 20]),
                'created_at' => now(),
            ],
            [
                'user_id' => $client->id,
                'event_type' => 'flood_warning',
                'spam_score_delta' => 20,
                'metadata' => json_encode(['rate' => 20, 'duplicate' => 0]),
                'created_at' => now(),
            ],
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/spam-events');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'user_id', 'event_type',
                        'spam_score_delta', 'metadata', 'created_at',
                        'user' => ['id', 'name', 'email', 'role'],
                    ],
                ],
                'current_page', 'last_page', 'per_page', 'total',
            ])
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.user.email', $client->email)
            ->assertJsonPath('data.0.event_type', 'flood_warning');
    }

    public function test_non_admin_cannot_list_spam_events(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($client);

        $this->getJson('/api/admin/spam-events')
            ->assertForbidden();
    }

    public function test_spam_events_can_be_filtered_by_user_id(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $alice = User::factory()->create(['role' => 'client']);
        $bob = User::factory()->create(['role' => 'client']);

        DB::table('spam_events')->insert([
            ['user_id' => $alice->id, 'event_type' => 'duplicate', 'spam_score_delta' => 20, 'metadata' => null, 'created_at' => now()],
            ['user_id' => $bob->id, 'event_type' => 'duplicate', 'spam_score_delta' => 20, 'metadata' => null, 'created_at' => now()],
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/spam-events?user_id='.$alice->id)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.user_id', $alice->id);
    }
}
