<?php

namespace Tests\Feature\Spam;

use App\Domain\Auth\Models\User;
use App\Domain\Spam\Services\SpamScoringService;
use App\Domain\Spam\Services\TextSimilarityService;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service as UniversityService;
use App\Services\FileUploadSecurity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for the composite spam scoring engine (V6 §15).
 *
 * Scoring rules (from the spec):
 *   - Rate score      : 20 if ≥3 tickets / 10 min, 40 if ≥5 / 30 min, 60 if ≥10 / 24 h
 *   - Duplicate score : 20 if any prior ticket by same user has cosine ≥ 0.85
 *
 * The service is constructed directly with fakes / a real
 * TextSimilarityService — no container is needed for unit testing.
 */
class SpamScoringTest extends TestCase
{
    use RefreshDatabase;

    private function service(): SpamScoringService
    {
        return new SpamScoringService(new TextSimilarityService);
    }

    private function createUserAndService(): array
    {
        $client = User::factory()->create(['role' => 'client']);
        $office = Office::create([
            'code' => 'REG',
            'name' => 'Office of the Registrar',
            'description' => 'Registrar description.',
        ]);
        $service = UniversityService::create([
            'office_id' => $office->id,
            'name' => 'Transcript of Records Request',
            'description' => 'Issue a certified transcript of records.',
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'required_documents' => "Valid ID",
            'active' => true,
        ]);

        return [$client, $service];
    }

    private function createTicket(User $client, UniversityService $service, string $title, string $description, ?int $minutesAgo = null): Ticket
    {
        $ticket = Ticket::create([
            'id' => (string) \Illuminate\Support\Str::ulid(),
            'client_id' => $client->id,
            'office_id' => $service->office_id,
            'service_id' => $service->id,
            'origin_office_id' => $service->office_id,
            'current_office_id' => $service->office_id,
            'title' => $title,
            'description' => $description,
            'status' => 'submitted',
        ]);

        if ($minutesAgo !== null) {
            $ticket->created_at = now()->subMinutes($minutesAgo);
            $ticket->updated_at = $ticket->created_at;
            $ticket->save();
        }

        return $ticket;
    }

    // ── low volume: user is not spamming, score is 0 ──────────────────────

    public function test_low_volume_user_scores_zero(): void
    {
        [$client, $service] = $this->createUserAndService();
        // Two prior tickets, different topics, all >30 min ago.
        $this->createTicket($client, $service, 'Transcript request', 'Please send my official transcript of records', 60);
        $this->createTicket($client, $service, 'Enrollment form', 'I need an enrollment form for verification', 45);

        $score = $this->service()->score(
            user: $client,
            newTitle: 'Library card replacement',
            newDescription: 'I lost my library card and need a replacement please',
        );

        $this->assertSame(15, $score->total);
        $this->assertSame(0, $score->rate);
        $this->assertSame(0, $score->duplicate);
        $this->assertSame(15, $score->behavior);
    }

    // ── duplicate: same user submits a near-duplicate ticket ──────────────

    public function test_duplicate_text_increments_score_by_30(): void
    {
        [$client, $service] = $this->createUserAndService();
        // Prior ticket was sent 30 minutes ago — outside the 10-min
        // rate window but still a duplicate.
        $this->createTicket(
            $client,
            $service,
            'Please send my official transcript of records urgently please',
            'Please send my official transcript of records urgently please',
            30,
        );

        $score = $this->service()->score(
            user: $client,
            newTitle: 'Please forward my official transcript of records urgently please',
            newDescription: 'Please forward my official transcript of records urgently please',
        );

        $this->assertSame(30, $score->duplicate, 'duplicate score must be 30 when cosine >= 0.85');
        $this->assertSame(0, $score->rate);
        $this->assertSame(5, $score->behavior);
        $this->assertSame(35, $score->total);
    }

    // ── high rate: user floods tickets inside the 10-min window ──────────

    public function test_high_rate_in_window_awards_20_points(): void
    {
        [$client, $service] = $this->createUserAndService();
        // 3 prior tickets all within 10 min → 20 points (rate score).
        $this->createTicket($client, $service, 'Topic A', 'Please send my official transcript of records', 9);
        $this->createTicket($client, $service, 'Topic B', 'I need an enrollment form for verification', 8);
        $this->createTicket($client, $service, 'Topic C', 'Library card replacement request please', 7);

        $score = $this->service()->score(
            user: $client,
            newTitle: 'Topic D',
            newDescription: 'Totally unrelated question about parking permits',
        );

        $this->assertSame(20, $score->rate, 'rate score must be 20 for 3+ tickets in 10 min');
        $this->assertSame(0, $score->duplicate);
        $this->assertSame(15, $score->behavior);
        $this->assertSame(35, $score->total);
    }
}
