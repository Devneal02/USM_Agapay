<?php

namespace Tests\Feature\Security;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * HTTP-level rate-limit tests.
 *
 * The named limiters (auth-limited / api-general / api-uploads / api-comments /
 * login) are defined in {@see \App\Providers\AppServiceProvider::boot()}.
 * We exercise the auth-limited throttle end-to-end (the strictest case) and
 * verify the per-minute caps for the other named limiters by inspecting the
 * X-RateLimit-* headers that {@see \Illuminate\Routing\Middleware\ThrottleRequests}
 * adds to every throttled response.
 */
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Roles must be seeded so factory users get their Spatie roles;
        // without them, permission-gated routes return 403 instead of 200/401.
        $this->seed(RolePermissionSeeder::class);

        // Each test gets a fresh cache so prior hits don't pollute counters.
        Cache::flush();
    }

    // ── auth-limited: 10/min/IP ───────────────────────────────────────────

    public function test_sixth_auth_request_returns_429(): void
    {
        $code = str_repeat('a', 64); // 64-char code satisfies `size:64` validation

        for ($i = 0; $i < 11; $i++) {
            $response = $this->postJson('/api/auth/token', ['code' => $code]);

            if ($i < 10) {
                // First 10 requests pass through the throttle; controller
                // returns 410 (code is well-formed but unknown).
                $this->assertNotSame(
                    429,
                    $response->status(),
                    "Request #{$i} should not be throttled, got 429.",
                );
            } else {
                $response->assertStatus(429);
            }
        }
    }

    public function test_429_response_includes_retry_after_header(): void
    {
        $code = str_repeat('a', 64);

        // Burn the budget: 10 allowed, the 11th hits 429.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/token', ['code' => $code])->assertStatus(410);
        }

        $response = $this->postJson('/api/auth/token', ['code' => $code]);

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');

        // Retry-After is the number of seconds (or HTTP-date); we only need to
        // confirm it parses to a positive integer.
        $retryAfter = (int) $response->headers->get('Retry-After');
        $this->assertGreaterThan(0, $retryAfter);
        $this->assertLessThanOrEqual(60, $retryAfter);
    }

    public function test_429_response_includes_ratelimit_headers(): void
    {
        $code = str_repeat('a', 64);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/token', ['code' => $code])->assertStatus(410);
        }

        $response = $this->postJson('/api/auth/token', ['code' => $code]);

        $response->assertStatus(429);
        $response->assertHeader('X-RateLimit-Limit', '10');
        $response->assertHeader('X-RateLimit-Remaining', '0');
    }

    public function test_ratelimit_remaining_decrements_with_each_request(): void
    {
        $code = str_repeat('a', 64);

        $expectedRemaining = [9, 8, 7, 6, 5, 4, 3, 2, 1, 0];
        foreach ($expectedRemaining as $i => $remaining) {
            $response = $this->postJson('/api/auth/token', ['code' => $code]);

            $this->assertNotSame(429, $response->status(), "Request #{$i} unexpectedly throttled.");
            $response->assertHeader('X-RateLimit-Limit', '10');
            $response->assertHeader('X-RateLimit-Remaining', (string) $remaining);
        }

        // 11th call must be the throttled one.
        $this->postJson('/api/auth/token', ['code' => $code])->assertStatus(429);
    }

    // ── api-general: 100/min/user-or-ip ───────────────────────────────────

    public function test_general_api_is_limited_to_100_per_minute(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        // A single authenticated request to a throttled route is enough to
        // inspect the cap. Tearing through 100 requests would be brittle and
        // is unnecessary: the limit is configured in AppServiceProvider.
        $response = $this->getJson('/api/tickets');

        $response->assertOk();
        $response->assertHeader('X-RateLimit-Limit', '100');
        $response->assertHeader('X-RateLimit-Remaining', '99');
    }

    public function test_general_api_limiter_is_registered_with_correct_max_attempts(): void
    {
        $limit = RateLimiter::limiter('api-general');

        $this->assertNotNull($limit, 'api-general limiter must be registered.');

        $request = \Illuminate\Http\Request::create('/api/tickets', 'GET');
        $resolved = $limit($request);

        $this->assertInstanceOf(\Illuminate\Cache\RateLimiting\Limit::class, $resolved);
        $this->assertSame(100, $resolved->maxAttempts);
    }

    // ── api-uploads: 30/min/user-or-ip ────────────────────────────────────

    public function test_upload_endpoint_is_limited_to_30_per_minute(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        // 401-ish (no ticket in DB, no payload) is fine — the throttle header
        // is added before the controller runs, so the cap is observable.
        $response = $this->postJson('/api/tickets/1/attachments', []);

        $response->assertHeader('X-RateLimit-Limit', '30');
        $response->assertHeader('X-RateLimit-Remaining', '29');
    }

    public function test_uploads_limiter_is_registered_with_correct_max_attempts(): void
    {
        $limit = RateLimiter::limiter('api-uploads');

        $this->assertNotNull($limit, 'api-uploads limiter must be registered.');

        $request = \Illuminate\Http\Request::create('/api/tickets/1/attachments', 'POST');
        $resolved = $limit($request);

        $this->assertInstanceOf(\Illuminate\Cache\RateLimiting\Limit::class, $resolved);
        $this->assertSame(30, $resolved->maxAttempts);
    }

    // ── api-comments: 20/min/user-or-ip ───────────────────────────────────

    public function test_comments_limiter_is_registered_with_correct_max_attempts(): void
    {
        $limit = RateLimiter::limiter('api-comments');

        $this->assertNotNull($limit, 'api-comments limiter must be registered.');

        $request = \Illuminate\Http\Request::create('/api/tickets/1/comments', 'POST');
        $resolved = $limit($request);

        $this->assertInstanceOf(\Illuminate\Cache\RateLimiting\Limit::class, $resolved);
        $this->assertSame(20, $resolved->maxAttempts);
    }

    // ── auth-limited limiter registration sanity check ────────────────────

    public function test_auth_limited_limiter_is_registered_with_correct_max_attempts(): void
    {
        $limit = RateLimiter::limiter('auth-limited');

        $this->assertNotNull($limit, 'auth-limited limiter must be registered.');

        $request = \Illuminate\Http\Request::create('/api/auth/token', 'POST');
        $resolved = $limit($request);

        $this->assertInstanceOf(\Illuminate\Cache\RateLimiting\Limit::class, $resolved);
        $this->assertSame(10, $resolved->maxAttempts);
    }

    // ── ticket-create: 5 per 10 min/user-or-ip ───────────────────────────

    public function test_ticket_create_limiter_is_registered_with_correct_max_attempts(): void
    {
        $limit = RateLimiter::limiter('ticket-create');

        $this->assertNotNull($limit, 'ticket-create limiter must be registered.');

        $request = \Illuminate\Http\Request::create('/api/tickets', 'POST');
        $resolved = $limit($request);

        $this->assertInstanceOf(\Illuminate\Cache\RateLimiting\Limit::class, $resolved);
        $this->assertSame(5, $resolved->maxAttempts);
        $this->assertSame(600, $resolved->decaySeconds);
    }

    // ── public-limited: 60/min/IP ────────────────────────────────────────

    public function test_public_limited_limiter_is_registered_with_correct_max_attempts(): void
    {
        $limit = RateLimiter::limiter('public-limited');

        $this->assertNotNull($limit, 'public-limited limiter must be registered.');

        $request = \Illuminate\Http\Request::create('/api/site', 'GET');
        $resolved = $limit($request);

        $this->assertInstanceOf(\Illuminate\Cache\RateLimiting\Limit::class, $resolved);
        $this->assertSame(60, $resolved->maxAttempts);
    }

    // ── Route middleware assignment ──────────────────────────────────────

    public function test_ticket_create_route_uses_ticket_create_throttle(): void
    {
        $routes = app('router')->getRoutes();

        $matched = false;
        foreach ($routes as $route) {
            if ($route->uri() === 'api/tickets' && in_array('POST', $route->methods(), true)) {
                $middleware = implode(',', $route->gatherMiddleware());
                $this->assertStringContainsString('ticket-create', $middleware, "POST /api/tickets should use throttle:ticket-create, got: {$middleware}");
                $matched = true;
            }
        }

        $this->assertTrue($matched, 'Expected to find POST /api/tickets route');
    }

    public function test_pre_consent_authed_routes_use_api_general_throttle(): void
    {
        $routes = app('router')->getRoutes();
        $checked = 0;

        foreach ($routes as $route) {
            $uri = $route->uri();
            if (in_array($uri, ['api/auth/me', 'api/auth/logout', 'api/features', 'api/legal/consent/accept'], true)) {
                $middleware = implode(',', $route->gatherMiddleware());
                $this->assertStringContainsString('api-general', $middleware, "Route {$uri} should use throttle:api-general, got: {$middleware}");
                $checked++;
            }
        }

        $this->assertGreaterThanOrEqual(4, $checked, 'Expected to inspect at least the four pre-consent routes');
    }

    public function test_public_read_routes_use_public_limited_throttle(): void
    {
        $routes = app('router')->getRoutes();
        $checked = 0;

        foreach ($routes as $route) {
            $uri = $route->uri();
            if ($uri === 'api/site' || preg_match('#^api/legal/\{type\}#', $uri)) {
                $middleware = implode(',', $route->gatherMiddleware());
                $this->assertStringContainsString('public-limited', $middleware, "Route {$uri} should use throttle:public-limited, got: {$middleware}");
                $checked++;
            }
        }

        $this->assertGreaterThanOrEqual(2, $checked, 'Expected to inspect both public read routes');
    }
}
