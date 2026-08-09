<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Tests for the dedicated System Administrator login endpoint
 * POST /api/admin/login registered in routes/api.php.
 *
 * The endpoint only authenticates users holding the Spatie `system_admin`
 * role, and every failure returns the same generic message so the response
 * never reveals which check failed (user missing / wrong password / disabled /
 * suspended / non-admin role).
 */
class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_MESSAGE = 'Invalid administrator credentials.';

    protected function setUp(): void
    {
        parent::setUp();
        // Roles/permissions must exist so the UserObserver auto-syncs the
        // Spatie role pivot when the denormalised `role` column is set.
        $this->seed(RolePermissionSeeder::class);
    }

    // ── Success path ───────────────────────────────────────────────────────

    public function test_system_admin_can_login_with_valid_credentials(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@usm.edu.ph',
            'password' => bcrypt('secret-password'),
            'role' => 'system_admin',
            'status' => 'active',
            'name' => 'Systems Admin',
        ]);

        $response = $this->postJson('/api/admin/login', [
            'email' => 'admin@usm.edu.ph',
            'password' => 'secret-password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'warning', 'user'])
            ->assertJsonPath('user.id', $admin->id)
            ->assertJsonPath('user.name', 'Systems Admin')
            ->assertJsonPath('user.email', 'admin@usm.edu.ph')
            ->assertJsonPath('user.role', 'system_admin')
            ->assertJsonPath('user.status', 'active')
            ->assertJsonPath('user.warning', false)
            ->assertJsonPath('user.presentation_profile', 'SYSTEM')
            ->assertJsonPath('warning', false);

        $this->assertNotEmpty($response->json('token'));
        $this->assertContains('system_admin', $response->json('user.roles'));
    }

    public function test_warning_system_admin_can_login_but_flagged(): void
    {
        User::factory()->create([
            'email' => 'warned@usm.edu.ph',
            'password' => bcrypt('secret-password'),
            'role' => 'system_admin',
            'status' => 'warning',
        ]);

        $this->postJson('/api/admin/login', [
            'email' => 'warned@usm.edu.ph',
            'password' => 'secret-password',
        ])
            ->assertOk()
            ->assertJsonPath('warning', true)
            ->assertJsonPath('user.warning', true)
            ->assertJsonPath('user.status', 'warning');
    }

    // ── Failure path — generic 401 ─────────────────────────────────────────

    public function test_wrong_password_returns_generic_message(): void
    {
        User::factory()->create([
            'email' => 'admin@usm.edu.ph',
            'password' => bcrypt('secret-password'),
            'role' => 'system_admin',
            'status' => 'active',
        ]);

        $this->postJson('/api/admin/login', [
            'email' => 'admin@usm.edu.ph',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);
    }

    public function test_unknown_email_returns_generic_message(): void
    {
        $this->postJson('/api/admin/login', [
            'email' => 'nobody@usm.edu.ph',
            'password' => 'secret-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);
    }

    public function test_non_admin_roles_are_rejected(): void
    {
        $nonAdmins = [
            ['role' => 'client', 'email' => 'client@usm.edu.ph'],
            ['role' => 'service_staff', 'email' => 'staff@usm.edu.ph'],
            ['role' => 'office_admin', 'email' => 'office@usm.edu.ph'],
        ];

        foreach ($nonAdmins as $account) {
            User::factory()->create([
                'email' => $account['email'],
                'password' => bcrypt('secret-password'),
                'role' => $account['role'],
                'status' => 'active',
            ]);

            $this->postJson('/api/admin/login', [
                'email' => $account['email'],
                'password' => 'secret-password',
            ])
                ->assertUnauthorized()
                ->assertJsonPath('message', self::GENERIC_MESSAGE);
        }
    }

    public function test_disabled_system_admin_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'disabled@usm.edu.ph',
            'password' => bcrypt('secret-password'),
            'role' => 'system_admin',
            'status' => 'disabled',
        ]);

        $this->postJson('/api/admin/login', [
            'email' => 'disabled@usm.edu.ph',
            'password' => 'secret-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);
    }

    public function test_suspended_system_admin_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'suspended@usm.edu.ph',
            'password' => bcrypt('secret-password'),
            'role' => 'system_admin',
            'status' => 'suspended',
        ]);

        $this->postJson('/api/admin/login', [
            'email' => 'suspended@usm.edu.ph',
            'password' => 'secret-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);
    }

    public function test_denormalized_role_column_alone_cannot_bypass_role_check(): void
    {
        $user = User::factory()->create([
            'email' => 'spoof@usm.edu.ph',
            'password' => bcrypt('secret-password'),
            'role' => 'system_admin',
            'status' => 'active',
        ]);

        // Strip the Spatie pivot so only the denormalised `role` column claims
        // system_admin — the endpoint must not trust it.
        DB::table('model_has_roles')
            ->where('model_id', $user->id)
            ->where('model_type', $user->getMorphClass())
            ->delete();

        $this->assertFalse($user->fresh()->isSystemAdmin());

        $this->postJson('/api/admin/login', [
            'email' => 'spoof@usm.edu.ph',
            'password' => 'secret-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);
    }

    // ── Validation & rate limiting ─────────────────────────────────────────

    public function test_missing_fields_returns_validation_error(): void
    {
        $this->postJson('/api/admin/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_invalid_email_format_returns_validation_error(): void
    {
        $this->postJson('/api/admin/login', [
            'email' => 'not-an-email',
            'password' => 'secret-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_endpoint_is_rate_limited(): void
    {
        Cache::flush();

        for ($i = 0; $i < 11; $i++) {
            $response = $this->postJson('/api/admin/login', [
                'email' => 'brute@usm.edu.ph',
                'password' => 'guess',
            ]);

            if ($i < 10) {
                $this->assertNotSame(
                    429,
                    $response->status(),
                    "Request #{$i} should not be throttled, got 429.",
                );
                $response->assertUnauthorized();
            } else {
                $response->assertStatus(429);
            }
        }
    }
}
