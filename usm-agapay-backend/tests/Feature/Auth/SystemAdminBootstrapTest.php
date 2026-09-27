<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\DTOs\GoogleUserDTO;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\GoogleAuthService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SystemAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SystemAdminBootstrapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set([
            'system-admin.email' => 'bootstrap@gmail.com',
            'system-admin.password' => 'Recovery-password-for-tests-123!',
            'system-admin.operator' => 'test-deployer',
        ]);
    }

    public function test_fresh_bootstrap_creates_working_admin_without_demo_data(): void
    {
        $this->seed(SystemAdminSeeder::class);
        $admin = User::sole();
        $this->assertTrue($admin->isSystemAdmin());
        $this->assertTrue($admin->hasPermissionTo('users.view'));
        $this->assertTrue(Hash::check(config('system-admin.password'), $admin->password));
        $this->assertDatabaseCount('offices', 0);
        $this->assertDatabaseCount('services', 0);
        $log = DB::table('audit_logs')->where('action', 'system_admin.bootstrapped')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('test-deployer', $log->payload);
        $this->assertStringNotContainsString('password', $log->payload);

        $linked = app(GoogleAuthService::class)->find(new GoogleUserDTO(
            'google-bootstrap', 'Admin', 'bootstrap@gmail.com', emailVerified: true,
        ));
        $this->assertSame($admin->id, $linked->id);
        $this->assertTrue($linked->isSystemAdmin());
        $token = app(GoogleAuthService::class)->issueToken($linked);
        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('presentation_profile', 'SYSTEM');
    }

    public function test_reruns_do_not_reset_password_status_or_existing_permissions(): void
    {
        $this->seed(SystemAdminSeeder::class);
        $admin = User::sole();
        $password = $admin->password;
        $admin->update(['status' => 'disabled']);
        config()->set('system-admin.password', 'Different-secret-password-456!');
        $this->seed(SystemAdminSeeder::class);
        $this->assertSame($password, $admin->fresh()->password);
        $this->assertSame('disabled', $admin->fresh()->status);
        config()->set('system-admin.email', 'second@gmail.com');
        $this->seed(SystemAdminSeeder::class);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'system_admin.bootstrapped')->count());
    }

    public function test_production_database_seeder_loads_baseline_without_demo_data(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();
        // Baseline configuration is seeded in every environment...
        $this->assertGreaterThan(0, DB::table('roles')->count());
        $this->assertGreaterThan(0, DB::table('permissions')->count());
        $this->assertGreaterThan(0, DB::table('features')->count());
        $this->assertGreaterThan(0, DB::table('faqs')->count());
        $this->assertGreaterThan(0, DB::table('legal_documents')->count());
        $this->assertGreaterThan(0, DB::table('evaluation_templates')->count());
        // ...while demo/test users, offices, and services are never seeded.
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('offices', 0);
        $this->assertDatabaseCount('services', 0);
    }

    public function test_existing_user_is_not_overwritten_by_bootstrap(): void
    {
        $user = User::factory()->create(['email' => 'bootstrap@gmail.com', 'role' => 'client']);
        try {
            $this->seed(SystemAdminSeeder::class);
            $this->fail('Bootstrap must reject an existing user.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('already belongs', $e->getMessage());
        }
        $this->assertSame('client', $user->fresh()->role);
    }

    public function test_missing_bootstrap_secrets_skip_without_creating_accounts(): void
    {
        config()->set('system-admin.password', null);
        $this->seed(SystemAdminSeeder::class);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('roles', 0);
    }

    public function test_removed_endpoint_is_not_registered(): void
    {
        $this->postJson('/api/admin/login')->assertNotFound();
    }

    public function test_emergency_login_is_explicit_admin_only_and_audited(): void
    {
        $this->seed(SystemAdminSeeder::class);
        $client = User::factory()->create(['role' => 'client', 'password' => 'Recovery-password-for-tests-123!']);
        $this->app->detectEnvironment(fn () => 'production');
        $credentials = ['email' => 'bootstrap@gmail.com', 'password' => config('system-admin.password')];
        config()->set('auth.emergency_login_enabled', false);
        $this->postJson('/api/auth/login', $credentials)->assertNotFound();
        config()->set('auth.emergency_login_enabled', true);
        $this->postJson('/api/auth/login', ['email' => $client->email, 'password' => $credentials['password']])->assertUnauthorized();
        $this->postJson('/api/auth/login', $credentials)->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.emergency_login']);
    }

    public function test_last_admin_survives_all_user_mutation_endpoints(): void
    {
        $this->seed(SystemAdminSeeder::class);
        $target = User::sole();
        $actor = User::factory()->create(['role' => 'system_admin', 'status' => 'active']);
        Sanctum::actingAs($actor);
        // Represents another request disabling the operator after authentication.
        // The mutation guard must use current database state, not the stale actor.
        DB::table('users')->where('id', $actor->id)->update(['status' => 'disabled']);

        $this->patchJson("/api/admin/users/{$target->id}/status", ['status' => 'disabled'])->assertConflict();
        $this->putJson("/api/users/{$target->id}", ['status' => 'suspended'])->assertConflict();
        $this->putJson("/api/admin/users/{$target->id}/role", ['role' => 'client'])->assertConflict();
        $this->postJson('/api/admin/users/bulk-role', ['user_ids' => [$target->id], 'role' => 'client'])->assertConflict();
        $this->deleteJson("/api/admin/users/{$target->id}")->assertConflict();
        $this->assertTrue($target->fresh()->isSystemAdmin());
        $this->assertSame('active', $target->fresh()->status);
    }

    public function test_another_admin_can_be_disabled_when_one_remains(): void
    {
        $this->seed(SystemAdminSeeder::class);
        $actor = User::sole();
        $target = User::factory()->create(['role' => 'system_admin', 'status' => 'active']);
        Sanctum::actingAs($actor);
        $this->patchJson("/api/admin/users/{$target->id}/status", ['status' => 'disabled'])->assertOk();
        $this->assertSame('disabled', $target->fresh()->status);
    }
}
