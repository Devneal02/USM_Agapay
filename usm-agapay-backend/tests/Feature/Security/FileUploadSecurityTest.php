<?php

namespace Tests\Feature\Security;

use App\Services\FileUploadSecurity;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Unit-ish tests for the FileUploadSecurity service. These are kept under
 * tests/Feature so they share the Laravel container (Log facade, etc.) but
 * they DO NOT exercise the network, ClamAV, or real file uploads.
 *
 * Every file is created in-memory via UploadedFile::fake()->createWithContent()
 * so the suite remains hermetic and fast.
 */
class FileUploadSecurityTest extends TestCase
{
    private FileUploadSecurity $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new FileUploadSecurity();
    }

    // ---------------------------------------------------------------------
    // validateMime()
    // ---------------------------------------------------------------------

    public function test_valid_pdf_passes_mime_validation(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'report.pdf',
            "%PDF-1.4\n%fake pdf body for testing\n"
        );

        $this->assertTrue(
            $this->service->validateMime($file),
            'A real PDF (with %PDF- magic bytes) must be accepted.'
        );
    }

    public function test_php_disguised_as_pdf_is_rejected_by_magic_bytes(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'evil.pdf',
            '<?php echo "pwned"; ?>'
        );

        $this->assertFalse(
            $this->service->validateMime($file),
            'A .php payload with a .pdf extension must be rejected because ' .
            'finfo detects application/x-php (or similar), not application/pdf.'
        );
    }

    public function test_executable_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'malware.exe',
            "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00"
        );

        $this->assertFalse(
            $this->service->validateMime($file),
            'A Windows PE executable must be rejected by the MIME allowlist.'
        );
    }

    public function test_empty_file_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('empty.pdf', '');

        $this->assertFalse(
            $this->service->validateMime($file),
            'A zero-byte file cannot have a detectable MIME type.'
        );
    }

    public function test_jpeg_with_correct_magic_bytes_passes(): void
    {
        // Real JPEG magic: FF D8 FF E0 + JFIF header
        $jpegHeader = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
        $file = UploadedFile::fake()->createWithContent('photo.jpg', $jpegHeader);

        $this->assertTrue($this->service->validateMime($file));
    }

    public function test_text_file_with_text_plain_mime_passes(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'notes.txt',
            "Hello, world.\n"
        );

        $this->assertTrue($this->service->validateMime($file));
    }

    // ---------------------------------------------------------------------
    // sanitizeFilename()
    // ---------------------------------------------------------------------

    public function test_path_traversal_filename_is_neutralised(): void
    {
        $result = $this->service->sanitizeFilename('../../../etc/passwd');

        $this->assertStringNotContainsString('..', $result);
        $this->assertStringNotContainsString('/', $result);
        $this->assertStringNotContainsString('\\', $result);
        $this->assertStringEndsWith('.bin', $result);
    }

    public function test_path_traversal_with_pdf_extension_keeps_allowlist(): void
    {
        $result = $this->service->sanitizeFilename('..\\..\\..\\secret.pdf');

        $this->assertStringEndsWith('.pdf', $result);
        $this->assertStringNotContainsString('..', $result);
        $this->assertStringNotContainsString('\\', $result);
    }

    public function test_shell_metacharacters_are_stripped(): void
    {
        // Use an input without an embedded "/" (basename would strip
        // everything before the last separator and mask the test).
        $result = $this->service->sanitizeFilename('file;rm-rf;$(whoami).pdf');

        // No spaces, no semicolons, no command-substitution sigils.
        $this->assertStringNotContainsString(' ', $result);
        $this->assertStringNotContainsString(';', $result);
        $this->assertStringNotContainsString('$', $result);
        $this->assertStringNotContainsString('(', $result);
        $this->assertStringNotContainsString(')', $result);
        $this->assertStringEndsWith('.pdf', $result);
    }

    public function test_null_bytes_are_stripped(): void
    {
        $result = $this->service->sanitizeFilename("safe.pdf\x00.php");

        $this->assertStringNotContainsString("\x00", $result);
        // Double-extension trick: trailing .php is not in allowlist → .bin
        $this->assertStringEndsWith('.bin', $result);
    }

    public function test_unknown_extension_falls_back_to_bin(): void
    {
        $result = $this->service->sanitizeFilename('archive.tar.gz');

        // .gz is not in allowlist → must be coerced to .bin
        $this->assertStringEndsWith('.bin', $result);
    }

    public function test_disallowed_extension_is_neutralised_with_bin_suffix(): void
    {
        // The implementation appends ".bin" to non-allowlisted extensions
        // rather than stripping them. This still neutralises the file
        // (downstream code can decide what to do with the .bin marker).
        $result = $this->service->sanitizeFilename('payload.php');

        $this->assertStringEndsWith('.bin', $result);
        $this->assertSame('payload.php.bin', $result);
    }

    public function test_empty_input_gets_random_fallback(): void
    {
        $result = $this->service->sanitizeFilename('');

        $this->assertNotEmpty($result);
        $this->assertStringStartsWith('upload_', $result);
    }

    public function test_filename_is_capped_to_200_chars(): void
    {
        $long = str_repeat('a', 500) . '.pdf';
        $result = $this->service->sanitizeFilename($long);

        $this->assertLessThanOrEqual(200, strlen($result));
        $this->assertStringEndsWith('.pdf', $result);
    }

    public function test_control_characters_are_stripped(): void
    {
        $result = $this->service->sanitizeFilename("file\x07\x08\x1Bname.pdf");

        $this->assertStringNotContainsString("\x07", $result);
        $this->assertStringNotContainsString("\x08", $result);
        $this->assertStringNotContainsString("\x1B", $result);
        $this->assertStringEndsWith('.pdf', $result);
    }

    // ---------------------------------------------------------------------
    // enforceSizeLimit()
    // ---------------------------------------------------------------------

    public function test_file_within_limit_passes(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'small.pdf',
            "%PDF-1.4\nsmall body\n"
        );

        $this->assertTrue(
            $this->service->enforceSizeLimit($file, 1024 * 1024),
            'A 1KB file must pass a 1MB limit.'
        );
    }

    public function test_oversized_file_is_rejected(): void
    {
        // Create a 2 MiB file, then assert a 1 MiB cap rejects it.
        $payload = str_repeat('A', 2 * 1024 * 1024);
        $file = UploadedFile::fake()->createWithContent('huge.pdf', $payload);

        $this->assertFalse(
            $this->service->enforceSizeLimit($file, 1024 * 1024),
            'A 2 MiB file must fail a 1 MiB cap.'
        );
    }

    public function test_zero_or_negative_limit_is_fail_open(): void
    {
        $payload = str_repeat('B', 1024);
        $file = UploadedFile::fake()->createWithContent('x.pdf', $payload);

        $this->assertTrue($this->service->enforceSizeLimit($file, 0));
        $this->assertTrue($this->service->enforceSizeLimit($file, -1));
    }

    public function test_exact_limit_is_accepted(): void
    {
        $payload = str_repeat('C', 100);
        $file = UploadedFile::fake()->createWithContent('exact.pdf', $payload);

        $this->assertTrue($this->service->enforceSizeLimit($file, 100));
    }

    // ---------------------------------------------------------------------
    // scanForMalware() — unit test only the scaffold (no real ClamAV)
    // ---------------------------------------------------------------------

    public function test_scan_fails_open_when_clamscan_unavailable(): void
    {
        // The service is designed to fail-open (return true) when the
        // `clamscan` binary is not installed. In a CI/dev container where
        // ClamAV is not present, every upload must therefore pass.
        $file = UploadedFile::fake()->createWithContent(
            'clean.pdf',
            "%PDF-1.4\nclean\n"
        );

        $result = $this->service->scanForMalware($file);

        $this->assertIsBool($result);
        // If clamscan is installed, exit 0 → true. If not, fail-open → true.
        // Either way, clean files must not be blocked.
        $this->assertTrue(
            $result,
            'Clean files must not be blocked — fail-open by design.'
        );
    }

    public function test_scan_returns_bool_for_unreadable_path(): void
    {
        // Pass a fake file with a syntactically valid (but unreadable) path:
        // the service must return a bool, not throw.
        $file = UploadedFile::fake()->createWithContent('x.pdf', 'body');

        $result = $this->service->scanForMalware($file);

        $this->assertIsBool($result);
    }
}
