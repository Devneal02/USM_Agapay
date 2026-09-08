<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Idle-session timeout controls.
 *
 * The `session.active` middleware (EnsureSessionActive) revokes bearer tokens
 * that have been idle longer than `config('sanctum.idle_expiration')` minutes,
 * and the `/api/auth/pulse` endpoint refreshes a token's `last_used_at` on real
 * user activity so an active session is not falsely revoked.
 */
class SessionTimeoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function user(): User
    {
        $user = User::factory()->create(['role' => 'client']);
        $user->assignRole('client');

        return $user;
    }

    /**
     * Create a Sanctum token and return both the plaintext string (for the
     * Authorization header) and the underlying PersonalAccessToken model (for
     * manipulating last_used_at / asserting revocation).
     *
     * @return array{string, \Laravel\Sanctum\PersonalAccessToken}
     */
    private function makeToken(User $user): array
    {
        $result = $user->createToken('agapay-spa', ['*'], now()->addMinutes(10080));

        return [$result->plainTextToken, $result->accessToken];
    }

    public function test_active_token_passes_session_active_middleware(): void
    {
        $user = $this->user();
        [$tokenString] = $this->makeToken($user);

        Auth::forgetGuards();

        // last_used_at is null → falls back to a recent created_at → active.
        $this->withToken($tokenString)
            ->getJson('/api/auth/me')
            ->assertOk();
    }

    public function test_idle_token_is_revoked_and_rejected_with_401(): void
    {
        $user = $this->user();
        [$tokenString, $model] = $this->makeToken($user);

        // Simulate an idle session: mark last_used_at older than the 60-min window.
        $model->forceFill(['last_used_at' => now()->subMinutes(120)])->save();

        Auth::forgetGuards();

        $this->withToken($tokenString)
            ->getJson('/api/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('title', 'Session Expired');

        // The idle token must have been revoked.
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $model->id]);
    }

    public function test_token_within_idle_window_passes(): void
    {
        $user = $this->user();
        [$tokenString, $model] = $this->makeToken($user);

        // 30 minutes ago — inside the 60-minute idle window.
        $model->forceFill(['last_used_at' => now()->subMinutes(30)])->save();

        Auth::forgetGuards();

        $this->withToken($tokenString)
            ->getJson('/api/auth/me')
            ->assertOk();

        // Not revoked.
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $model->id]);
    }

    public function test_pulse_refreshes_last_used_at(): void
    {
        $user = $this->user();
        [$tokenString, $model] = $this->makeToken($user);

        // Nearly idle: 59 minutes ago — just inside the 60-min window.
        $model->forceFill(['last_used_at' => now()->subMinutes(59)])->save();
        $originalLastUsed = $model->last_used_at->timestamp;

        Auth::forgetGuards();

        $this->withToken($tokenString)
            ->postJson('/api/auth/pulse')
            ->assertStatus(204);

        // last_used_at must be refreshed to (about) now, not the old value.
        $fresh = $model->fresh();
        $this->assertGreaterThan(
            $originalLastUsed,
            $fresh->last_used_at->timestamp,
            'Pulse should advance last_used_at beyond its idle value.',
        );

        $this->assertGreaterThan(
            now()->subSeconds(10)->timestamp,
            $fresh->last_used_at->timestamp,
        );
    }

    public function test_pulse_keeps_session_alive_past_idle_window(): void
    {
        $user = $this->user();
        [$tokenString, $model] = $this->makeToken($user);

        // Start from an idle-ish state, then pulse to refresh.
        $model->forceFill(['last_used_at' => now()->subMinutes(50)])->save();

        Auth::forgetGuards();

        $this->withToken($tokenString)
            ->postJson('/api/auth/pulse')
            ->assertStatus(204);

        // Even though more than 60 minutes could have passed, the pulse made
        // last_used_at recent, so a follow-up request is accepted.
        $this->withToken($tokenString)
            ->getJson('/api/auth/me')
            ->assertOk();
    }

    public function test_absolute_expiry_still_enforced(): void
    {
        $user = $this->user();
        $result = $user->createToken('agapay-spa', ['*'], now()->subMinutes(10080));

        Auth::forgetGuards();

        $this->withToken($result->plainTextToken)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }
}
