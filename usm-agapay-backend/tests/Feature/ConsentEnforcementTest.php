<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use Database\Seeders\LegalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The Terms & Privacy signup-consent gate has been removed. Users simply read
 * the /terms and /privacy pages; nothing is enforced or re-prompted.
 */
class ConsentEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(LegalSeeder::class);
    }

    private function officeAdmin(): User
    {
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->assignRole('office_admin');

        return $officeAdmin;
    }

    public function test_consent_status_endpoint_is_reachable_without_consent(): void
    {
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/legal/consent/status')
            ->assertOk()
            ->assertJsonPath('data.terms.consented', false)
            ->assertJsonPath('data.privacy.consented', false);
    }

    public function test_consent_accept_endpoint_is_reachable(): void
    {
        $user = $this->officeAdmin();
        $user->givePermissionTo('consent.accept');
        Sanctum::actingAs($user);

        $docs = \App\Domain\Legal\Models\LegalDocument::whereIn('type', ['terms', 'privacy'])
            ->published()
            ->pluck('id')
            ->all();

        $this->postJson('/api/legal/consent/accept', ['document_ids' => $docs])
            ->assertStatus(201);
    }

    public function test_protected_endpoints_are_reachable_without_consent(): void
    {
        // No recorded consent and no consent_prompted flag — the gate is gone,
        // so this user can use the app normally.
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/tickets')->assertOk();
    }

    public function test_auth_me_is_reachable_without_consent(): void
    {
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/auth/me')->assertOk();
    }

    public function test_system_admin_is_not_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/tickets')->assertOk();
    }
}