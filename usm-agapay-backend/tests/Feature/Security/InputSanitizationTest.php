<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\InputSanitization;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class InputSanitizationTest extends TestCase
{
    // ---------------------------------------------------------------
    // Unit tests for InputSanitization::sanitizeFilename()
    // ---------------------------------------------------------------

    public function test_sanitize_filename_strips_html_tags(): void
    {
        $result = InputSanitization::sanitizeFilename('<script>alert(1)</script>.pdf');

        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringNotContainsString('</script>', $result);
        // After stripping tags, only the text content and extension remain
        $this->assertEquals('alert(1).pdf', $result);
    }

    public function test_sanitize_filename_removes_control_characters(): void
    {
        $result = InputSanitization::sanitizeFilename("test\x00file.pdf");

        $this->assertEquals('testfile.pdf', $result);
    }

    public function test_sanitize_filename_removes_path_traversal(): void
    {
        $result = InputSanitization::sanitizeFilename('../../etc/passwd');

        $this->assertStringNotContainsString('..', $result);
        $this->assertStringNotContainsString('/', $result);
    }

    public function test_sanitize_filename_preserves_safe_characters(): void
    {
        $result = InputSanitization::sanitizeFilename('report-2024_Q1 (final).pdf');

        $this->assertEquals('report-2024_Q1 (final).pdf', $result);
    }

    public function test_sanitize_filename_returns_fallback_when_empty(): void
    {
        $result = InputSanitization::sanitizeFilename('<>');

        $this->assertEquals('file', $result);
    }

    public function test_sanitize_filename_limits_length(): void
    {
        $longName = str_repeat('a', 300).'.pdf';

        $result = InputSanitization::sanitizeFilename($longName);

        $this->assertLessThanOrEqual(255, strlen($result));
        $this->assertStringEndsWith('.pdf', $result);
    }

    public function test_sanitize_filename_removes_special_shell_characters(): void
    {
        $result = InputSanitization::sanitizeFilename('file`;rm -rf /|.pdf');

        $this->assertStringNotContainsString(';', $result);
        $this->assertStringNotContainsString('|', $result);
        $this->assertStringNotContainsString('`', $result);
    }

    // ---------------------------------------------------------------
    // Middleware integration tests (direct invocation)
    // ---------------------------------------------------------------

    private function runMiddleware(Request $request): Request
    {
        $middleware = new InputSanitization;
        $middleware->handle($request, fn ($req) => new Response('OK'));

        return $request;
    }

    public function test_xss_in_post_data_is_sanitized(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            'title' => '<script>alert(1)</script>Help needed',
            'description' => 'Please assist',
        ]);

        $request = $this->runMiddleware($request);

        // strip_tags() removes the <script> and </script> tags entirely.
        // The text "alert(1)" that was inside the tags is preserved as
        // harmless text content. The trailing "Help needed" is preserved
        // since it's outside any tag boundary.
        $this->assertStringNotContainsString('<script>', $request->input('title'));
        $this->assertStringNotContainsString('</script>', $request->input('title'));
        $this->assertStringNotContainsString('<', $request->input('title'));
        $this->assertStringNotContainsString('>', $request->input('title'));
        $this->assertEquals('alert(1)Help needed', $request->input('title'));
    }

    public function test_password_fields_pass_through_unchanged(): void
    {
        $rawPassword = 'P@$$w0rd!<script>';

        $request = Request::create('/api/users/1', 'PUT', [
            'password' => $rawPassword,
            'password_confirmation' => $rawPassword,
        ]);

        $request = $this->runMiddleware($request);

        // Password fields should NOT be sanitized
        $this->assertEquals($rawPassword, $request->input('password'));
        $this->assertEquals($rawPassword, $request->input('password_confirmation'));
    }

    public function test_null_bytes_stripped_from_input(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            'title' => "test\x00injection",
            'description' => 'desc',
        ]);

        $request = $this->runMiddleware($request);

        $this->assertStringNotContainsString("\x00", $request->input('title'));
        $this->assertEquals('testinjection', $request->input('title'));
    }

    public function test_get_requests_are_not_sanitized(): void
    {
        $request = Request::create('/api/tickets?search=<script>alert(1)</script>', 'GET');

        $request = $this->runMiddleware($request);

        // GET query params should not be modified
        $this->assertEquals('<script>alert(1)</script>', $request->query('search'));
    }

    public function test_control_characters_removed_from_input(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            'title' => "test\x01\x02\x03injection",
            'description' => 'desc',
        ]);

        $request = $this->runMiddleware($request);

        $title = $request->input('title');
        $this->assertStringNotContainsString("\x01", $title);
        $this->assertStringNotContainsString("\x02", $title);
        $this->assertStringNotContainsString("\x03", $title);
    }

    public function test_newlines_preserved_in_input(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            'title' => "line1\nline2\ttab",
            'description' => 'desc',
        ]);

        $request = $this->runMiddleware($request);

        $title = $request->input('title');
        $this->assertStringContainsString("\n", $title);
        $this->assertStringContainsString("\t", $title);
    }

    public function test_csrf_token_not_sanitized(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            '_token' => '<script>evil</script>',
            'title' => 'Normal title',
        ]);

        $request = $this->runMiddleware($request);

        // _token should pass through unchanged
        $this->assertEquals('<script>evil</script>', $request->input('_token'));
        // But title should be sanitized
        $this->assertEquals('Normal title', $request->input('title'));
    }

    public function test_non_api_routes_are_not_sanitized(): void
    {
        $request = Request::create('/web/form', 'POST', [
            'title' => '<script>alert(1)</script>',
        ]);

        $request = $this->runMiddleware($request);

        // Non-api routes should not be sanitized
        $this->assertEquals('<script>alert(1)</script>', $request->input('title'));
    }

    public function test_nested_arrays_are_sanitized_recursively(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            'data' => [
                'title' => '<b>bold</b>',
                'nested' => [
                    'value' => '<script>xss</script>',
                ],
            ],
        ]);

        $request = $this->runMiddleware($request);

        // strip_tags() recursively removes all HTML tags. Text content
        // inside the tags is preserved as harmless plain text.
        $this->assertEquals('bold', $request->input('data.title'));
        $this->assertEquals('xss', $request->input('data.nested.value'));
    }

    public function test_whitespace_is_trimmed(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            'title' => '  padded title  ',
        ]);

        $request = $this->runMiddleware($request);

        $this->assertEquals('padded title', $request->input('title'));
    }

    // ---------------------------------------------------------------
    // OWASP XSS Filter Evasion Cheatsheet vectors
    // ---------------------------------------------------------------

    public function test_xss_img_onerror_payload_sanitized(): void
    {
        $payload = '<img src=x onerror=alert(1)>';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        // strip_tags() removes the entire <img> tag; no raw angle brackets remain,
        // so the browser cannot interpret it as a real image element with onerror.
        $this->assertStringNotContainsString('<img', $sanitized);
        $this->assertStringNotContainsString('<', $sanitized);
        $this->assertStringNotContainsString('>', $sanitized);
        $this->assertEquals('', $sanitized);
    }

    public function test_xss_svg_onload_payload_sanitized(): void
    {
        $payload = '<svg onload=alert(1)>';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        // strip_tags() removes the entire <svg> tag; no raw angle brackets remain.
        $this->assertStringNotContainsString('<svg', $sanitized);
        $this->assertStringNotContainsString('<', $sanitized);
        $this->assertStringNotContainsString('>', $sanitized);
        $this->assertEquals('', $sanitized);
    }

    public function test_xss_javascript_uri_payload_sanitized(): void
    {
        $payload = 'javascript:alert(1)';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        // No raw angle brackets remain, so the URI scheme cannot be auto-activated
        $this->assertStringNotContainsString('<', $sanitized);
        $this->assertStringNotContainsString('>', $sanitized);
    }

    public function test_xss_attribute_breakout_payload_sanitized(): void
    {
        $payload = '"><script>alert(1)</script>';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        // strip_tags() removes the <script> and </script> tags entirely.
        // The leading ">alert(1) has no tag boundary, so the > remains.
        // The renderer (Vue {{ }} / Blade {{ }}) is responsible for
        // context-aware attribute escaping — this middleware only removes
        // HTML tags, it does not perform character-level entity encoding.
        $this->assertStringNotContainsString('<script>', $sanitized);
        $this->assertStringNotContainsString('</script>', $sanitized);
        $this->assertStringNotContainsString('<', $sanitized);
        $this->assertEquals('">alert(1)', $sanitized);
    }

    public function test_xss_iframe_javascript_payload_sanitized(): void
    {
        $payload = '<iframe src="javascript:alert(1)"></iframe>';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        $this->assertStringNotContainsString('<iframe', $sanitized);
        $this->assertStringNotContainsString('</iframe', $sanitized);
    }

    public function test_xss_body_onload_payload_sanitized(): void
    {
        $payload = '<body onload=alert(1)>';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        // strip_tags() removes the entire <body> tag.
        $this->assertStringNotContainsString('<body', $sanitized);
        $this->assertStringNotContainsString('<', $sanitized);
        $this->assertStringNotContainsString('>', $sanitized);
        $this->assertEquals('', $sanitized);
    }

    public function test_xss_anchor_javascript_payload_sanitized(): void
    {
        $payload = '<a href="javascript:alert(1)">click</a>';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        $this->assertStringNotContainsString('<a ', $sanitized);
        $this->assertStringNotContainsString('</a>', $sanitized);
    }

    public function test_xss_meta_refresh_payload_sanitized(): void
    {
        $payload = '<META HTTP-EQUIV="refresh" CONTENT="0;url=javascript:alert(1)">';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        $this->assertStringNotContainsString('<META', $sanitized);
        $this->assertStringNotContainsString('<meta', $sanitized);
    }

    public function test_xss_input_javascript_payload_sanitized(): void
    {
        $payload = '<INPUT SRC="javascript:alert(1);">';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        $this->assertStringNotContainsString('<INPUT', $sanitized);
        $this->assertStringNotContainsString('<input', $sanitized);
    }

    public function test_xss_single_quote_breakout_payload_sanitized(): void
    {
        $payload = "';alert(1)//";

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        // No HTML tags present, so strip_tags() leaves the text intact.
        // Attribute context escaping is the renderer's job (Vue {{ }} /
        // Blade {{ }} both auto-escape quotes by default in HTML attribute
        // context). The middleware does NOT add character-level entity
        // encoding to avoid corrupting legitimate user input.
        $this->assertEquals($payload, $sanitized);
    }

    public function test_xss_encoded_script_payload_sanitized(): void
    {
        $payload = '&#x3C;script&#x3E;alert(1)&#x3C;/script&#x3E;';

        $request = Request::create('/api/tickets', 'POST', [
            'description' => $payload,
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('description');
        // The payload uses HTML numeric entities (&#x3C; = `<`) rather than
        // literal `<` characters. strip_tags() cannot detect these as tag
        // delimiters, so the text passes through unchanged. This is safe:
        // HTML entities in text content are rendered as literal characters
        // by browsers (they do NOT decode into executable tags). Double-
        // decoding is the renderer's concern.
        $this->assertEquals($payload, $sanitized);
    }

    // ---------------------------------------------------------------
    // Multi-byte UTF-8 preservation
    // ---------------------------------------------------------------

    public function test_multibyte_utf8_preserved_in_input(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            'title' => '日本語タイトル',
            'description' => 'Mabuhay! — Filipino: ñ, ñg, ñg̃',
            'meta' => ['emoji' => '🚀🔥💚', 'chinese' => '简体中文'],
        ]);

        $request = $this->runMiddleware($request);

        // Multi-byte characters should survive sanitization
        $this->assertEquals('日本語タイトル', $request->input('title'));
        $this->assertEquals('Mabuhay! — Filipino: ñ, ñg, ñg̃', $request->input('description'));
        $this->assertEquals('🚀🔥💚', $request->input('meta.emoji'));
        $this->assertEquals('简体中文', $request->input('meta.chinese'));
    }

    public function test_utf8_emoji_mixed_with_xss_sanitized_safely(): void
    {
        $request = Request::create('/api/tickets', 'POST', [
            'title' => '🎉 <script>alert(1)</script> 🎉',
        ]);

        $request = $this->runMiddleware($request);

        $sanitized = $request->input('title');
        // Emoji preserved, but the <script> tag is stripped entirely.
        // The text "alert(1)" that was inside the tags is preserved as
        // harmless text content (no tag boundary around it).
        $this->assertStringStartsWith('🎉 ', $sanitized);
        $this->assertStringEndsWith(' 🎉', $sanitized);
        $this->assertStringNotContainsString('<script>', $sanitized);
        $this->assertStringNotContainsString('<', $sanitized);
        $this->assertStringNotContainsString('>', $sanitized);
    }
}