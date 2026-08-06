<?php

namespace Tests\Feature\Spam;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service as UniversityService;
use App\Domain\Ticket\Models\Ticket;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * HTTP-level test for the SpamGuard middleware wired to the ticket
 * create route (V6 §15).
 *
 * Verifies:
 *   - First request: 201, no warning header
 *   - Immediate near-duplicate: 201, `X-Spam-Warning: score=20` header
 *   - 3+ tickets inside 10 min: 201 with warning header (rate score)
 */
class SpamGuardMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private UniversityService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // POST /api/tickets is gated on tickets.create; roles must be seeded
        // so the client factory user gets its Spatie role synced.
        $this->seed(RolePermissionSeeder::class);

        $office = Office::create([
            'code' => 'REG',
            'name' => 'Registrar',
            'description' => 'Registrar office.',
        ]);

        $this->service = UniversityService::create([
            'office_id' => $office->id,
            'name' => 'Transcript Request',
            'description' => 'Issue a certified transcript of records.',
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'required_documents' => 'Valid ID',
            'active' => true,
        ]);
    }

    private function payload(string $title, string $description): array
    {
        return [
            'service_id' => $this->service->id,
            'title' => $title,
            'description' => $description,
        ];
    }

    public function test_first_ticket_creates_with_no_warning(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($client);

        $response = $this->postJson('/api/tickets', $this->payload(
            'Please send my official transcript of records urgently please',
            'Please send my official transcript of records urgently please',
        ));

        $response->assertCreated();
        $this->assertFalse(
            $response->headers->has('X-Spam-Warning'),
            'First ticket must not emit a spam warning header.',
        );
    }

    public function test_near_duplicate_emits_spam_warning_header(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($client);

        // Seed a cancelled_by_client prior ticket with the same content
        // so the active-ticket guard doesn't fire (only non-terminal
        // statuses block creation) but the duplicate scorer still
        // finds it in the user's history.
        Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $this->service->office_id,
            'service_id' => $this->service->id,
            'origin_office_id' => $this->service->office_id,
            'current_office_id' => $this->service->office_id,
            'title' => 'Please send my official transcript of records urgently please',
            'description' => 'Please send my official transcript of records urgently please',
            'status' => 'cancelled_by_client',
        ]);

        // Now submit a near-duplicate — must create (warning tier)
        // and emit X-Spam-Warning header (duplicate=30, behavior=5 for new account = 35).
        $response = $this->postJson('/api/tickets', $this->payload(
            'Please forward my official transcript of records urgently please',
            'Please forward my official transcript of records urgently please',
        ));

        $response->assertCreated();
        $this->assertNotNull(
            $response->headers->get('X-Spam-Warning'),
        );

        $this->assertDatabaseHas('spam_events', [
            'user_id' => $client->id,
            'event_type' => 'duplicate',
            'spam_score_delta' => 35,
        ]);
    }

    public function test_high_rate_emits_spam_warning_with_rate_event(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($client);

        // Seed 3 cancelled_by_client tickets inside the 10-min window
        // so the active-ticket guard doesn't fire. The SpamGuard
        // middleware scores over all tickets (not just active ones),
        // so cancelled tickets still count toward the rate.
        for ($i = 0; $i < 3; $i++) {
            Ticket::create([
                'id' => (string) Str::ulid(),
                'client_id' => $client->id,
                'office_id' => $this->service->office_id,
                'service_id' => $this->service->id,
                'origin_office_id' => $this->service->office_id,
                'current_office_id' => $this->service->office_id,
                'title' => "Older topic {$i}",
                'description' => "Older topic {$i} description",
                'status' => 'cancelled_by_client',
            ]);
        }

        // The next request sees 3 prior tickets in the last 10 min
        // → rate score 20 → must carry X-Spam-Warning.
        $response = $this->postJson('/api/tickets', $this->payload(
            'Yet another topic',
            'Yet another topic with completely different content',
        ));

        $this->assertSame(
            'score=35',
            $response->headers->get('X-Spam-Warning'),
            'Expected X-Spam-Warning: score=35 (rate=20, behavior=15).',
        );
    }
}
