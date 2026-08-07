<?php

namespace Tests\Feature\Localization;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service as UniversityService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Verifies that the `SetLocale` middleware + `lang/tl.json` /
 * `lang/ceb.json` translation files actually surface translated
 * validation/auth error messages in API responses.
 *
 * The pre-existing tests already assert the RFC 7807 envelope for
 * validation errors. We layer locale awareness on top: when the client
 * sends `Accept-Language: tl-PH` or `ceb-PH`, the human-readable
 * message inside `errors.<field>[]` should be in that language, while
 * the response structure (status, type, title, detail) stays the same.
 *
 * Test data uses a client (which we authenticate) hitting a route that
 * triggers validation failures, e.g. POST /api/tickets with empty body.
 */
class TranslatedValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // POST /api/tickets is gated on tickets.create; roles must be seeded
        // so the client factory user gets its Spatie role synced.
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_default_response_when_no_locale_header_uses_english(): void
    {
        $this->actingAsClient();

        $response = $this->postJson('/api/tickets', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors']);

        $messages = collect($response->json('errors'))->flatten()->all();

        // English default — every message should be in English.
        $this->assertNotEmpty($messages);
        foreach ($messages as $message) {
            $this->assertIsString($message);
            $this->assertStringStartsWith('The ', $message);
        }
    }

    public function test_tl_ph_header_returns_tagalog_validation_messages(): void
    {
        $this->actingAsClient();

        $response = $this->withHeaders(['Accept-Language' => 'tl-PH'])
            ->postJson('/api/tickets', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors']);

        $this->assertTagalogMessages($response->json('errors'));
    }

    public function test_short_tl_header_also_returns_tagalog(): void
    {
        $this->actingAsClient();

        $response = $this->withHeaders(['Accept-Language' => 'tl'])
            ->postJson('/api/tickets', []);

        $response->assertStatus(422);

        $this->assertTagalogMessages($response->json('errors'));
    }

    public function test_ceb_ph_header_returns_cebuano_validation_messages(): void
    {
        $this->actingAsClient();

        $response = $this->withHeaders(['Accept-Language' => 'ceb-PH'])
            ->postJson('/api/tickets', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors']);

        $this->assertCebuanoMessages($response->json('errors'));
    }

    public function test_short_ceb_header_also_returns_cebuano(): void
    {
        $this->actingAsClient();

        $response = $this->withHeaders(['Accept-Language' => 'ceb'])
            ->postJson('/api/tickets', []);

        $response->assertStatus(422);

        $this->assertCebuanoMessages($response->json('errors'));
    }

    public function test_x_locale_header_returns_tagalog_validation_messages(): void
    {
        $this->actingAsClient();

        $response = $this->withHeaders(['X-Locale' => 'tl'])
            ->postJson('/api/tickets', []);

        $response->assertStatus(422);

        $this->assertTagalogMessages($response->json('errors'));
    }

    public function test_x_locale_bisaya_alias_returns_cebuano_validation_messages(): void
    {
        $this->actingAsClient();

        $response = $this->withHeaders(['X-Locale' => 'bisaya'])
            ->postJson('/api/tickets', []);

        $response->assertStatus(422);

        $this->assertCebuanoMessages($response->json('errors'));
    }

    public function test_translation_uses_attribute_name_in_target_language(): void
    {
        $this->actingAsClient();

        // Sending the "title" field with fewer than 5 characters should
        // produce a `min:5` error. We want the field label "title" to
        // be translated to the local word ("pamagit" in Tagalog,
        // "titulo" in Cebuano), not the raw English attribute name.
        $response = $this->withHeaders(['Accept-Language' => 'tl-PH'])
            ->postJson('/api/tickets', [
                'service_id' => 1,
                'title' => 'hi',
                'description' => 'Short description that is long enough to pass the min:10 rule for description.',
            ]);

        $response->assertStatus(422);

        $titleErrors = $response->json('errors.title') ?? [];
        $this->assertNotEmpty($titleErrors, 'Expected at least one error for the title field.');

        // The message must contain the Tagalog word for "title" ("pamagit")
        // and NOT the English word "title" in the :attribute slot.
        $found = false;
        foreach ($titleErrors as $message) {
            if (str_contains($message, 'pamagit')) {
                $found = true;
                $this->assertStringNotContainsStringIgnoringCase(
                    'title field',
                    $message,
                    "Tagalog message should not contain English 'title': {$message}",
                );
                break;
            }
        }

        $this->assertTrue(
            $found,
            'Expected Tagalog title-min error to translate the field name to "pamagit". Got: '
                .json_encode($titleErrors, JSON_UNESCAPED_UNICODE),
        );
    }

    public function test_unsupported_locale_falls_back_to_english(): void
    {
        $this->actingAsClient();

        $response = $this->withHeaders(['Accept-Language' => 'fr-FR'])
            ->postJson('/api/tickets', []);

        $response->assertStatus(422);

        // English fallback — every message should start with "The ".
        $messages = collect($response->json('errors'))->flatten()->all();
        $this->assertNotEmpty($messages);
        foreach ($messages as $message) {
            $this->assertStringStartsWith('The ', $message);
        }
    }

    public function test_custom_form_request_message_is_translated_in_tagalog(): void
    {
        // The StoreTicketRequest has a custom message for the
        // 'office_id.prohibited' rule. This test sends 'office_id'
        // alongside valid service_id/title/description and asserts the
        // Tagalog rendering of the custom message.
        $service = $this->createService();
        $this->actingAsClient();

        $response = $this->withHeaders(['Accept-Language' => 'tl-PH'])
            ->postJson('/api/tickets', [
                'office_id' => $service->office_id,
                'service_id' => $service->id,
                'title' => 'Valid title for the ticket',
                'description' => 'This is a valid description that is long enough to pass the minimum length rule.',
            ]);

        $response->assertStatus(422);

        $officeErrors = $response->json('errors.office_id') ?? [];
        $this->assertNotEmpty(
            $officeErrors,
            'Expected office_id to fail with the prohibited rule.',
        );

        // The custom English message starts with "Select a service only.".
        // The Tagalog version starts with "Pumili lamang ng serbisyo.".
        $foundTagalog = false;
        foreach ($officeErrors as $message) {
            if (str_contains($message, 'Pumili lamang ng serbisyo')) {
                $foundTagalog = true;
                break;
            }
        }

        $this->assertTrue(
            $foundTagalog,
            'Expected the custom "Select a service only." message to be translated to Tagalog. Got: '
                .json_encode($officeErrors, JSON_UNESCAPED_UNICODE),
        );
    }

    public function test_rfc7807_envelope_remains_unchanged_in_translated_responses(): void
    {
        // Locale changes should not affect the structural shape of the
        // error — just the human-readable content inside `errors`.
        $this->actingAsClient();

        $response = $this->withHeaders(['Accept-Language' => 'ceb-PH'])
            ->postJson('/api/tickets', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors'])
            ->assertJsonPath('type', '/errors/validation')
            ->assertJsonPath('title', 'Validation Error')
            ->assertJsonPath('status', 422)
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    // ── Helpers ──────────────────────────────────────────────────────

    /**
     * Assert every error message in the response is in Tagalog.
     *
     * Tagalog messages always start with either "Kinakailangan" (required),
     * "Ang" (common article for "the"), "Dapat" (must), or "Hindi" (no/not).
     * We check that NO message starts with the English "The " prefix.
     */
    private function assertTagalogMessages(array $errors): void
    {
        $messages = collect($errors)->flatten()->all();

        $this->assertNotEmpty(
            $messages,
            'Expected at least one validation error message in the response.',
        );

        foreach ($messages as $message) {
            $this->assertIsString($message);
            $this->assertStringStartsNotWith(
                'The ',
                $message,
                "Expected Tagalog message, got English: {$message}",
            );
        }
    }

    /**
     * Assert every error message in the response is in Cebuano.
     *
     * Cebuano messages start with "Ang" (the), "Gikinahanglan" (required),
     * "Dili" (no/not), or "Palihug" (please). We just check that no
     * message starts with the English "The " prefix.
     */
    private function assertCebuanoMessages(array $errors): void
    {
        $messages = collect($errors)->flatten()->all();

        $this->assertNotEmpty(
            $messages,
            'Expected at least one validation error message in the response.',
        );

        foreach ($messages as $message) {
            $this->assertIsString($message);
            $this->assertStringStartsNotWith(
                'The ',
                $message,
                "Expected Cebuano message, got English: {$message}",
            );
        }
    }

    private function createClient(): \App\Domain\Auth\Models\User
    {
        return User::factory()->create(['role' => 'client']);
    }

    private function actingAsClient(): void
    {
        Sanctum::actingAs($this->createClient());
    }

    private function createService(): UniversityService
    {
        $office = Office::create([
            'name' => 'Registrar',
            'code' => 'REG',
            'description' => 'Registrar description.',
            'active' => true,
        ]);

        return UniversityService::create([
            'office_id' => $office->id,
            'name' => 'Transcript Request',
            'description' => 'Request an official transcript of records.',
            'arta_classification' => 'simple',
            'priority_level' => 'medium',
            'active' => true,
        ]);
    }
}
