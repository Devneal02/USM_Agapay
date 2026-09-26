<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Legal\Models\LegalDocument;
use Database\Seeders\LegalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LegalDocumentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cookie_revision_publishing_and_history_use_the_same_type(): void
    {
        $this->seed([RolePermissionSeeder::class, LegalSeeder::class]);
        $original = LegalDocument::where('type', 'cookie')->firstOrFail();
        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));
        $id = $this->postJson('/api/admin/legal', [
            'type' => 'cookie', 'title' => 'Updated cookies', 'content' => 'New published storage information.',
        ])->assertCreated()->json('data.id');
        $this->getJson('/api/legal/cookie')->assertOk()->assertJsonPath('data.id', $original->id);
        $this->postJson("/api/admin/legal/{$id}/publish")->assertOk();
        $this->getJson('/api/legal/cookie')->assertOk()->assertJsonPath('data.id', $id);
        $this->assertSame('archived', $original->fresh()->status);
        $this->getJson('/api/admin/legal/cookie/history')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $id);
        $this->putJson("/api/admin/legal/{$id}", ['content' => 'Rewrite'])->assertUnprocessable();
        $this->assertDatabaseHas('audit_logs', ['action' => 'legal.document.published', 'entity_id' => (string) $id]);
    }

    public function test_seeding_preserves_existing_content_and_archived_history(): void
    {
        $this->seed(LegalSeeder::class);
        $doc = LegalDocument::where('type', 'cookie')->firstOrFail();
        $doc->update(['content' => 'Institution-reviewed policy', 'status' => 'archived']);
        $this->seed(LegalSeeder::class);
        $this->assertSame('Institution-reviewed policy', $doc->fresh()->content);
        $this->assertSame('archived', $doc->fresh()->status);
        $this->assertDatabaseCount('legal_documents', 3);
        $this->getJson('/api/legal/cookie')->assertNotFound();
    }

    public function test_public_reader_needs_no_login_but_history_and_mutations_do(): void
    {
        $this->seed(LegalSeeder::class);
        $this->getJson('/api/legal/terms')->assertOk();
        $this->getJson('/api/legal/privacy')->assertOk();
        $this->getJson('/api/legal/cookie')->assertOk();
        $this->getJson('/api/admin/legal/cookie/history')->assertUnauthorized();
        $this->postJson('/api/admin/legal', [])->assertUnauthorized();
    }
}
