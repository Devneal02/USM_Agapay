<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // /api/auth/me and /api/auth/me/avatar are gated on profile view/edit;
        // roles must be seeded so the UserObserver can sync the Spatie role.
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_profile_update_rejects_phone_containing_letters(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($user);

        $this->putJson('/api/auth/me', [
            'name' => 'Rey Gonzalez',
            'phone' => '0917abc12345',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_profile_update_accepts_phone_with_digits_and_separators(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($user);

        $this->putJson('/api/auth/me', [
            'name' => 'Rey Gonzalez',
            'phone' => '+63 917 123 4567',
        ])->assertOk()
            ->assertJsonPath('phone', '+63 917 123 4567');
    }

    public function test_avatar_upload_stores_on_public_disk_and_returns_public_url(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->createWithContent(
            'avatar.jpg',
            "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00",
        );

        $response = $this->post('/api/auth/me/avatar', ['avatar' => $file])
            ->assertOk();

        $user->refresh();
        $path = $user->avatar_path;
        $this->assertNotNull($path);
        $this->assertStringStartsWith('avatars/', $path);

        Storage::disk('public')->assertExists($path);
        $response->assertJsonPath('avatar_url', Storage::disk('public')->url($path));
    }

    public function test_avatar_upload_replaces_previous_avatar_on_public_disk(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'client']);
        $oldPath = 'avatars/old-avatar.jpg';
        Storage::disk('public')->put($oldPath, 'fake-image-bytes');
        $user->update(['avatar_path' => $oldPath]);
        Sanctum::actingAs($user->fresh());

        $file = UploadedFile::fake()->createWithContent(
            'avatar.jpg',
            "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00",
        );

        $this->post('/api/auth/me/avatar', ['avatar' => $file])
            ->assertOk();

        Storage::disk('public')->assertMissing($oldPath);

        $user->refresh();
        Storage::disk('public')->assertExists($user->avatar_path);
    }
}