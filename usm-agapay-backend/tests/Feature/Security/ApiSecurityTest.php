<?php

namespace Tests\Feature\Security;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Routes are gated by Spatie `permission:` middleware; roles must be
        // seeded so factory users get their Spatie roles.
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_only_routes_reject_clients(): void
    {
        Sanctum::actingAs(User::factory()->create([
            'role' => 'client',
        ]));

        $this->getJson('/api/audit')
            ->assertForbidden()
            ->assertJsonPath('message', 'User does not have the right permissions.');

        $this->postJson('/api/offices', [
            'name' => 'Registrar',
            'code' => 'REG',
        ])->assertForbidden();
    }

    public function test_staff_routes_allow_service_staff_after_authentication(): void
    {
        Sanctum::actingAs(User::factory()->create([
            'role' => 'service_staff',
        ]));

        $this->getJson('/api/reports/tickets')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_office_admin_routes_are_limited_from_system_admin_areas(): void
    {
        Sanctum::actingAs(User::factory()->create([
            'role' => 'office_admin',
        ]));

        $this->getJson('/api/reports/tickets')
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        $this->getJson('/api/audit')
            ->assertForbidden();
    }

    public function test_system_admin_can_list_audit_logs(): void
    {
        Sanctum::actingAs(User::factory()->create([
            'role' => 'system_admin',
        ]));

        $this->getJson('/api/audit')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'per_page', 'total'])
            ->assertJsonPath('data.0.action', 'user.created');
    }

    public function test_api_responses_include_security_headers_and_disable_cache(): void
    {
        $this->getJson('/api/tickets')
            ->assertUnauthorized()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Pragma', 'no-cache');
    }

    public function test_auth_routes_are_rate_limited(): void
    {
        $server = ['REMOTE_ADDR' => '192.0.2.55'];

        // auth-limited: 10/min/IP — first 10 pass through the throttle, 11th hits 429.
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables($server)
                ->postJson('/api/auth/token', [])
                ->assertUnprocessable();
        }

        $this->withServerVariables($server)
            ->postJson('/api/auth/token', [])
            ->assertTooManyRequests();
    }

    /**
     * Regression: invalid Sanctum token must yield RFC 7807 401 JSON, not HTTP 500
     * ("Route [login] not defined.").
     *
     * The Authenticate middleware previously invoked the framework's default
     * `route('login')` redirect path, which threw RouteNotFoundException for
     * this API-only app. The fix in `bootstrap/app.php` registers
     * `redirectGuestsTo(fn () => null)` so the AuthenticationException can
     * bubble up to the renderer as 401.
     */
    public function test_unauthenticated_request_returns_401_not_500(): void
    {
        $response = $this->getJson('/api/tickets/01KV43J2MNZCJ6CRXNY2XQXNCC', [
            'Authorization' => 'Bearer invalid-token-12345',
        ]);

        $response->assertStatus(401);
        $response->assertJsonStructure(['type', 'title', 'status', 'detail']);
        $this->assertStringNotContainsString('Route [login]', $response->getContent());
    }

    public function test_missing_token_also_returns_401_not_500(): void
    {
        $response = $this->getJson('/api/tickets/01KV43J2MNZCJ6CRXNY2XQXNCC');

        $response->assertStatus(401);
        $response->assertJsonStructure(['type', 'title', 'status', 'detail']);
        $this->assertStringNotContainsString('Route [login]', $response->getContent());
    }
}
