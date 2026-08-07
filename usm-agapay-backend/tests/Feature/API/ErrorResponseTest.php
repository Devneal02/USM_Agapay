<?php

namespace Tests\Feature\API;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Verifies that API error responses conform to RFC 7807
 * (Problem Details for HTTP APIs).
 *
 * Every error response on /api/* must carry the standard members
 * `type`, `title`, `status`, and `detail`. Validation errors additionally
 * expose an `errors` extension member with field-level details.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc7807
 */
class ErrorResponseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Roles/permissions must exist so the client factory user (created
        // with just a `role` column) gets its Spatie role synced by the
        // UserObserver and can pass the `permission:` route middleware.
        $this->seed(RolePermissionSeeder::class);
    }

    // ── 404 Not Found ───────────────────────────────────────────────

    public function test_404_returns_rfc7807_problem_details(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $response = $this->getJson('/api/tickets/99999');

        $response->assertNotFound()
            ->assertJsonStructure(['type', 'title', 'status', 'detail'])
            ->assertJsonPath('type', 'about:blank')
            ->assertJsonPath('title', 'Not Found')
            ->assertJsonPath('status', 404)
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    // ── 422 Validation Error ────────────────────────────────────────

    public function test_422_returns_rfc7807_problem_details_with_errors(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $response = $this->postJson('/api/tickets', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors'])
            ->assertJsonPath('title', 'Validation Error')
            ->assertJsonPath('status', 422)
            ->assertJsonStructure([
                'errors' => ['service_id', 'title', 'description'],
            ]);
    }

    // ── 403 Forbidden ───────────────────────────────────────────────

    public function test_403_returns_rfc7807_problem_details_with_type_uri(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        // The bootstrap exception handler converts Laravel's
        // AuthorizationException into our RFC 7807 403 envelope.
        Route::get('/api/__test/forbidden', function () {
            throw new AuthorizationException('You do not have permission to perform this action.');
        });

        $response = $this->getJson('/api/__test/forbidden');

        $response->assertForbidden()
            ->assertJsonStructure(['type', 'title', 'status', 'detail'])
            ->assertJsonPath('type', '/errors/forbidden')
            ->assertJsonPath('title', 'Forbidden')
            ->assertJsonPath('status', 403)
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    // ── 429 Too Many Requests ───────────────────────────────────────

    public function test_429_includes_retry_after_header(): void
    {
        // The auth-limited throttle allows 10 requests/minute/IP
        // (see AppServiceProvider::boot). 11 attempts must trip it.
        for ($i = 0; $i < 11; $i++) {
            $response = $this->postJson('/api/auth/token', []);
        }

        $response->assertStatus(429);
        $this->assertNotNull(
            $response->headers->get('Retry-After'),
            'Expected Retry-After header on 429 response'
        );

        // Clear the limiter so this test does not leak state into
        // other tests that hit the same endpoints. RateLimiter::clear()
        // targets the raw key while ThrottleRequests stores a hashed key,
        // so a full cache flush is the reliable reset.
        Cache::flush();
        RateLimiter::clear('127.0.0.1');
    }

    // ── 500 Internal Server Error ───────────────────────────────────

    public function test_500_returns_generic_problem_details_without_leaking_details(): void
    {
        // Force the production-style generic message: the debug stack
        // trace and internal exception class name must never appear in
        // the response body.
        config(['app.debug' => false]);

        Route::get('/api/__test/boom', function () {
            throw new \RuntimeException('SECRET_STACK_TRACE_TOKEN_DO_NOT_LEAK');
        });

        $response = $this->getJson('/api/__test/boom');

        $response->assertStatus(500)
            ->assertJsonStructure(['type', 'title', 'status', 'detail'])
            ->assertJsonPath('type', 'about:blank')
            ->assertJsonPath('title', 'Internal Server Error')
            ->assertJsonPath('status', 500)
            ->assertHeader('Content-Type', 'application/problem+json');

        $body = json_encode($response->json());
        $this->assertStringNotContainsString('SECRET_STACK_TRACE_TOKEN_DO_NOT_LEAK', $body);
        $this->assertStringNotContainsString('RuntimeException', $body);

        foreach (['exception', 'trace', 'file', 'line'] as $leakedKey) {
            $this->assertArrayNotHasKey(
                $leakedKey,
                $response->json(),
                "Response must not leak '{$leakedKey}' in 500 body"
            );
        }
    }
}
