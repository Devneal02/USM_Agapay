<?php

namespace Tests\Feature\Security;

use App\Domain\Auth\Models\User;
use App\Http\Middleware\SecureUpload;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecureUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake(config('filesystems.default'));
    }

    /**
     * Drive the SecureUpload middleware with an arbitrary request so the
     * magic-byte checks are exercised deterministically.
     */
    private function runMiddleware(Request $request): void
    {
        $middleware = new SecureUpload();
        $middleware->handle($request, fn () => new Response('next', 200));
    }

    private function fakeJpeg(string $name): UploadedFile
    {
        // Real JPEG magic bytes so finfo detects image/jpeg without GD.
        return UploadedFile::fake()->createWithContent(
            $name,
            "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00",
        );
    }

    public function test_valid_jpeg_magic_bytes_pass_validate_upload(): void
    {
        $request = Request::create('/api/auth/me/avatar', 'POST');
        $request->files->set('avatar', $this->fakeJpeg('photo.jpg'));

        // Should not throw.
        $this->runMiddleware($request);
        $this->assertTrue(true);
    }

    public function test_avatar_rejects_non_image_content_by_magic_bytes(): void
    {
        // A txt file renamed to .jpg: extension says jpg, but magic bytes
        // are text/plain which is not in the avatar image allowlist.
        $file = UploadedFile::fake()->createWithContent(
            'avatar.jpg',
            'not actually an image - just plain text content',
        );

        $request = Request::create('/api/auth/me/avatar', 'POST');
        $request->files->set('avatar', $file);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\BadRequestHttpException::class);
        $this->runMiddleware($request);
    }

    public function test_files_accept_allowed_document_type(): void
    {
        // Minimal valid PDF header so finfo detects application/pdf.
        $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";

        $file = UploadedFile::fake()->createWithContent('report.pdf', $pdf);

        $request = Request::create('/api/tickets/xxx/attachments', 'POST');
        $request->files->set('files', [$file]);

        $this->runMiddleware($request);
        $this->assertTrue(true);
    }

    public function test_files_reject_script_payload_with_image_extension(): void
    {
        // A PHP payload given a safe-looking .png extension. Extension is on
        // the allowlist but the magic bytes are not an allowed MIME.
        $file = UploadedFile::fake()->createWithContent(
            'evil.png',
            "<?php system('rm -rf /'); echo 'owned'; ?>",
        );

        $request = Request::create('/api/tickets/xxx/attachments', 'POST');
        $request->files->set('files', [$file]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\BadRequestHttpException::class);
        $this->runMiddleware($request);
    }

    public function test_request_with_no_files_passes_through(): void
    {
        $request = Request::create('/api/tickets', 'POST');

        $this->runMiddleware($request);
        $this->assertTrue(true);
    }

    public function test_avatar_endpoint_accepts_valid_image(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $this->post('/api/auth/me/avatar', [
            'avatar' => $this->fakeJpeg('avatar.jpg'),
        ])->assertOk();
    }

    public function test_avatar_endpoint_rejects_non_image_file(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $this->post('/api/auth/me/avatar', [
            'avatar' => UploadedFile::fake()->createWithContent(
                'avatar.exe',
                'MZ not an image at all......',
            ),
        ])->assertStatus(400);
    }
}
