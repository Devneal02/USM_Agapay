<?php

namespace Tests\Feature\Security;

use App\Domain\Auth\DTOs\GoogleUserDTO;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\GoogleAuthService;
use App\Domain\Auth\Services\OAuthFlow;
use App\Domain\Notification\Models\Notification;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeStat;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use App\Events\NotificationSent;
use App\Events\OfficeScoreUpdated;
use App\Events\TicketAssigned;
use App\Events\TicketStatusChanged;
use App\Events\TicketUpdated;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthBoundaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function login(User $user): string
    {
        Auth::forgetGuards();
        $token = $user->createToken('test', ['*'], now()->addHour())->plainTextToken;
        $this->withToken($token);

        return $token;
    }

    public function test_delegated_role_assignment_cannot_promote_self_or_bulk_to_system_admin(): void
    {
        $actor = User::factory()->create(['role' => 'client']);
        $actor->givePermissionTo('roles.assign_role');
        $this->login($actor);
        $this->putJson("/api/admin/users/{$actor->id}/role", ['role' => 'system_admin'])->assertForbidden();
        $this->postJson('/api/admin/users/bulk-role', ['user_ids' => [$actor->id], 'role' => 'system_admin'])->assertForbidden();
        $this->assertFalse($actor->fresh()->isSystemAdmin());
    }

    public function test_system_admin_can_assign_roles(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $target = User::factory()->create(['role' => 'client']);
        $this->login($admin);
        $this->putJson("/api/admin/users/{$target->id}/role", ['role' => 'service_staff'])->assertOk();
        $this->assertTrue($target->fresh()->hasRole('service_staff'));
    }

    public function test_delegated_admin_cannot_grant_unheld_permissions_or_create_privileged_roles(): void
    {
        $actor = User::factory()->create(['role' => 'client']);
        $actor->givePermissionTo(['permissions.edit', 'roles.create', 'roles.clone']);
        $target = User::factory()->create(['role' => 'client']);
        $this->login($actor);
        $this->postJson("/api/admin/users/{$target->id}/permissions", ['permission' => 'users.impersonate'])->assertForbidden();
        $this->postJson('/api/admin/roles', [
            'name' => 'elevated', 'display_name' => 'Elevated', 'presentation_profile' => 'CLIENT',
            'permissions' => ['users.impersonate'],
        ])->assertForbidden();
        $role = Role::findByName('system_admin', 'web');
        $this->postJson("/api/admin/roles/{$role->id}/clone")->assertForbidden();
        $this->assertDatabaseMissing('roles', ['name' => 'elevated']);
        $this->assertFalse($target->fresh()->hasPermissionTo('users.impersonate'));
    }

    public function test_user_editor_cannot_modify_system_admin_or_create_higher_privilege_user(): void
    {
        $actor = User::factory()->create(['role' => 'client']);
        $actor->givePermissionTo(['users.edit', 'users.delete', 'roles.assign_role']);
        $admin = User::factory()->create(['role' => 'system_admin']);
        $this->login($actor);
        $this->patchJson("/api/admin/users/{$admin->id}/status", ['status' => 'disabled'])->assertForbidden();
        $this->putJson("/api/users/{$admin->id}", ['name' => 'Changed'])->assertForbidden();
        $this->deleteJson("/api/admin/users/{$admin->id}")->assertForbidden();
        $this->postJson('/api/admin/users', [
            'name' => 'Elevated', 'email' => 'elevated@example.test', 'password' => 'Test-pass-123',
            'password_confirmation' => 'Test-pass-123', 'role' => 'office_admin',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'elevated@example.test']);
    }

    public function test_oauth_exchange_requires_matching_browser_and_is_single_use(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $code = str_repeat('a', 64);
        $secret = str_repeat('b', 64);
        Cache::put('oauth_code:'.$code, ['user_id' => $user->id, 'binding' => hash('sha256', $secret)], 60);
        $this->postJson('/api/auth/token', ['code' => $code])->assertStatus(410);
        $this->withCredentials()->withUnencryptedCookie(OAuthFlow::COOKIE, 'wrong')->postJson('/api/auth/token', ['code' => $code])->assertStatus(410);
        $this->assertTrue(Cache::has('oauth_code:'.$code));
        $this->withUnencryptedCookie(OAuthFlow::COOKIE, $secret)->postJson('/api/auth/token', ['code' => $code])->assertOk();
        $this->postJson('/api/auth/token', ['code' => $code])->assertStatus(410);
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_oauth_callback_rejects_state_from_another_browser_without_consuming_it(): void
    {
        $state = str_repeat('c', 64);
        Cache::put('oauth_state:'.$state, ['mode' => 'login', 'binding' => hash('sha256', 'other-browser')], 60);
        $response = $this->get('/api/auth/google/callback?state='.$state);
        $response->assertRedirect();
        $this->assertStringContainsString('error=oauth_state', $response->headers->get('Location'));
        $this->assertTrue(Cache::has('oauth_state:'.$state));
    }

    public function test_google_linking_requires_verified_email_and_preserves_existing_identity(): void
    {
        $user = User::factory()->create(['role' => 'client', 'google_id' => 'original']);
        $service = app(GoogleAuthService::class);
        $this->assertNull($service->find(new GoogleUserDTO('original', 'Name', $user->email)));
        $this->assertNull($service->find(new GoogleUserDTO('different', 'Name', $user->email, emailVerified: true)));
        $this->assertSame('original', $user->fresh()->google_id);
        $this->assertSame($user->id, $service->find(new GoogleUserDTO('original', 'Name', $user->email, emailVerified: true))->id);
    }

    public function test_browser_bound_oauth_callback_and_exchange_succeed_once(): void
    {
        $user = User::factory()->create(['role' => 'client', 'google_id' => 'google-123']);
        $google = (new \Laravel\Socialite\Two\User)->setRaw(['email_verified' => true])->map([
            'id' => 'google-123', 'name' => $user->name, 'email' => $user->email, 'avatar' => null,
        ]);
        $provider = \Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('stateless')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $state = str_repeat('d', 64);
        $secret = str_repeat('e', 64);
        $cookie = OAuthFlow::COOKIE.'_'.$state;
        Cache::put('oauth_state:'.$state, ['mode' => 'login', 'binding' => hash('sha256', $secret), 'cookie' => $cookie], 60);
        $response = $this->withUnencryptedCookie($cookie, $secret)
            ->get('/api/auth/google/callback?state='.$state)->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('code', $query);
        $this->withCredentials()->postJson('/api/auth/token', ['code' => $query['code']])->assertOk()
            ->assertJsonPath('user.id', $user->id)->assertCookieExpired($cookie);
        $this->assertFalse(Cache::has('oauth_state:'.$state));
        $this->assertFalse(Cache::has('oauth_code:'.$query['code']));
    }

    public function test_oauth_consumption_does_not_bypass_another_consumers_lock(): void
    {
        $key = 'oauth_code:'.str_repeat('f', 64);
        Cache::put($key, ['user_id' => 1, 'binding' => hash('sha256', 'browser')], 60);
        $lock = Cache::lock('consume:'.$key, 10);
        $this->assertTrue($lock->get());
        $request = Request::create('/api/auth/token', 'POST', [], [OAuthFlow::COOKIE => 'browser']);
        try {
            $this->assertNull(app(OAuthFlow::class)->consume($key, $request));
            $this->assertTrue(Cache::has($key));
        } finally {
            $lock->release();
        }
        $this->assertSame(1, app(OAuthFlow::class)->consume($key, $request)['user_id']);
        $this->assertNull(app(OAuthFlow::class)->consume($key, $request));
    }

    public function test_suspension_revokes_own_and_originated_impersonation_tokens(): void
    {
        $actor = User::factory()->create(['role' => 'system_admin']);
        $target = User::factory()->create(['role' => 'client']);
        $this->login($actor);
        $this->postJson("/api/admin/users/{$target->id}/impersonate")->assertOk();
        $actor->update(['status' => 'suspended']);
        $this->assertSame(0, $actor->tokens()->count());
        $this->assertSame(0, $target->tokens()->count());
        $actor->update(['status' => 'active']);
        Auth::forgetGuards();
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_impersonation_is_rejected_after_operator_loses_authority(): void
    {
        $actor = User::factory()->create(['role' => 'client']);
        $actor->givePermissionTo('users.impersonate');
        $target = User::factory()->create(['role' => 'client']);
        $this->login($actor);
        $token = $this->postJson("/api/admin/users/{$target->id}/impersonate")->assertOk()->json('token');
        $this->assertNotNull($target->tokens()->first()->expires_at);
        $actor->revokePermissionTo('users.impersonate');
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
        $this->assertSame(0, $target->tokens()->count());
    }

    public function test_broadcast_auth_rejects_suspended_and_idle_sessions(): void
    {
        $user = User::factory()->create(['role' => 'client', 'status' => 'suspended']);
        $this->login($user);
        $body = ['socket_id' => '123.456', 'channel_name' => 'private-users.'.$user->id];
        $this->postJson('/broadcasting/auth', $body)->assertForbidden();
        $user->update(['status' => 'active']);
        $user->tokens()->update(['last_used_at' => now()->subHours(2)]);
        Auth::forgetGuards();
        $this->postJson('/broadcasting/auth', $body)->assertUnauthorized();
    }

    public function test_ticket_channel_uses_api_visibility_and_permissions(): void
    {
        // Channel callbacks are registered on the default test broadcaster.
        $channels = Broadcast::getChannels();
        $authorize = $channels['tickets.{ticket}'];
        $owner = User::factory()->create(['role' => 'client']);
        $other = User::factory()->create(['role' => 'client']);
        $office = Office::create(['name' => 'Test', 'code' => 'TEST', 'active' => true]);
        $service = Service::create([
            'office_id' => $office->id, 'name' => 'Test', 'arta_classification' => 'simple', 'priority_level' => 'medium', 'active' => true,
        ]);
        $ticket = Ticket::create([
            'id' => (string) Str::ulid(),
            'client_id' => $owner->id, 'service_id' => $service->id, 'office_id' => $office->id,
            'origin_office_id' => $office->id, 'current_office_id' => $office->id,
            'title' => 'Private ticket', 'description' => 'Private', 'status' => 'submitted',
        ]);
        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($office);
        $this->assertTrue($authorize($owner, $ticket->id));
        $this->assertFalse($authorize($other, $ticket->id));
        $this->assertFalse($authorize($staff, $ticket->id));
        $owner->syncRoles([]);
        $owner->givePermissionTo('tickets.view');
        $this->assertFalse($authorize($owner->fresh(), $ticket->id));
        $this->login($owner->fresh());
        $this->getJson('/api/tickets')->assertOk();
        $this->getJson('/api/tickets/'.$ticket->id)->assertForbidden();
        $this->getJson('/api/tickets/'.$ticket->id.'/transfers')->assertForbidden();
    }

    public function test_existing_subscribers_receive_no_protected_payload(): void
    {
        foreach ([new TicketUpdated(new Ticket), new TicketAssigned(new Ticket, 1),
            new TicketStatusChanged(new Ticket, 'open'), new NotificationSent(new Notification),
            new OfficeScoreUpdated(new OfficeStat)] as $event) {
            $this->assertSame(['refresh' => true], $event->broadcastWith());
        }
    }
}
