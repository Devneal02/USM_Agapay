<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Legal\Models\LegalDocument;
use App\Domain\Legal\Models\UserConsent;
use Database\Seeders\LegalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Enforcement of the Terms & Privacy consent gate via the
 * EnsureConsentAccepted middleware (V6 §Legal & Consent).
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

    /** Give the user a recorded consent for both published docs. */
    private function consent(User $user): void
    {
        foreach (LegalDocument::whereIn('type', ['terms', 'privacy'])->published()->get() as $doc) {
            UserConsent::create([
                'user_id' => $user->id,
                'legal_document_id' => $doc->id,
                'document_version' => $doc->version,
                'accepted_at' => now(),
            ]);
        }
    }

    public function test_consent_status_endpoint_is_reachable_without_consent(): void
    {
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/legal/consent/status')
            ->assertOk()
            ->assertJsonPath('data.terms.consented', false)
            ->assertJsonPath('data.privacy.consented', false)
            ->assertJsonPath('data.requires_consent', true);
    }

    public function test_auth_me_is_reachable_without_consent(): void
    {
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/auth/me')->assertOk();
    }

    public function test_protected_endpoint_blocks_unconsented_user(): void
    {
        Sanctum::actingAs($this->officeAdmin());

        $this->getJson('/api/offices')
            ->assertStatus(403)
            ->assertJsonPath('type', 'consent_required')
            ->assertJsonPath('consent_required', true);
    }

    public function test_protected_endpoint_allows_consented_user(): void
    {
        $user = $this->officeAdmin();
        $this->consent($user);
        Sanctum::actingAs($user);

        // /api/tickets is directly reachable by an office_admin (no additional
        // policy gate), so it cleanly isolates the consent-middleware effect.
        $this->getJson('/api/tickets')->assertOk();

        // Both terms + privacy consents must still be recorded.
        $this->assertSame(
            2,
            UserConsent::where('user_id', $user->id)->count(),
            'Expected both terms + privacy consents to be recorded.',
        );
    }

    public function test_system_admin_bypasses_consent_gate(): void
    {
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/offices')->assertOk();
    }

    public function test_impersonation_token_bypasses_consent_gate(): void
    {
        // A brand-new service_staff who has never completed signup consent.
        $target = User::factory()->create(['role' => 'service_staff']);
        $target->assignRole('service_staff');

        // A normal (non-impersonation) token is blocked by the consent gate.
        $normalToken = $target->createToken('target-session')->plainTextToken;
        $this->withToken($normalToken)
            ->getJson('/api/offices')
            ->assertStatus(403)
            ->assertJsonPath('type', 'consent_required');

        // An admin impersonating the user must NOT be blocked by the
        // signup-consent gate — consent only applies to the user's own sign-in.
        $admin = User::factory()->create(['role' => 'system_admin']);
        $admin->assignRole('system_admin');
        $impersonationToken = $target->createToken('impersonation:'.$admin->id)->plainTextToken;

        // Forget the resolved auth guard so the new token is re-authenticated.
        \Illuminate\Support\Facades\Auth::forgetGuards();

        $this->withToken($impersonationToken)
            ->getJson('/api/tickets')
            ->assertOk();
    }

    public function test_returning_user_is_not_re_prompted_on_new_document_version(): void
    {
        // A returning user has already completed the first-time signup consent flow.
        $user = $this->officeAdmin();
        $user->update(['consent_prompted' => true]);
        Sanctum::actingAs($user);

        // A brand-new Terms version is published after their original signup.
        $terms = LegalDocument::where('type', 'terms')->published()->first();
        LegalDocument::create([
            'type' => 'terms',
            'title' => 'Terms & Conditions v' . ($terms->version + 1),
            'content' => 'Updated terms',
            'version' => $terms->version + 1,
            'status' => 'published',
            'published_at' => now(),
        ]);
        LegalDocument::where('type', 'terms')->where('version', '<', $terms->version + 1)
            ->update(['status' => 'archived']);

        // The user has NOT accepted the new version, but because they already
        // went through first-time signup consent, they must not be blocked or
        // re-prompted.
        $this->getJson('/api/legal/consent/status')
            ->assertOk()
            ->assertJsonPath('data.terms.consented', false)
            ->assertJsonPath('data.requires_consent', false);

        // /api/tickets is directly reachable by an office_admin (no extra policy
        // gate), isolating the consent-middleware effect. The user is NOT blocked
        // even though they have not accepted the freshly published version.
        $this->getJson('/api/tickets')->assertOk();
    }
}
