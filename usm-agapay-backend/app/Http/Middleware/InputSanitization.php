<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sanitizes incoming request input to prevent XSS and injection attacks.
 *
 * - Strips HTML/JS tags via strip_tags() (real XSS vector neutralization)
 * - Trims whitespace from string values
 * - Strips NULL bytes (\x00) from strings
 * - Removes control characters (except \n, \r, \t)
 * - Sanitizes uploaded file original names to prevent Content-Disposition XSS
 * - Skips password fields, file upload content, and CSRF token
 * - Only processes POST/PUT/PATCH on api/* routes
 *
 * NOTE: This middleware does NOT encode HTML entities. Output encoding is the
 * responsibility of the renderer (Vue `{{ }}` interpolation and Laravel's
 * `e()` / Blade `{{ }}` helpers). Encoding at the input layer corrupts
 * legitimate user data (names, addresses, technical terms) and provides no
 * additional protection beyond proper output encoding.
 */
class InputSanitization
{
    /**
     * Fields that must pass through unchanged (no sanitization).
     */
    private const SKIP_FIELDS = [
        'password',
        'password_confirmation',
        '_token',
    ];

    /**
     * Control characters to strip (keep \n \r \t).
     * Matches C0 controls (0x00-0x08, 0x0B, 0x0C, 0x0E-0x1F) and DEL (0x7F).
     */
    private const CONTROL_CHAR_PATTERN = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/';

    /**
     * Safe characters for filenames: alphanumeric, dash, underscore, dot, space, parentheses.
     * Everything else is stripped to prevent Content-Disposition header injection.
     */
    private const FILENAME_SAFE_PATTERN = '/[^a-zA-Z0-9\-_\.\s\(\)]/';

    public function handle(Request $request, Closure $next): Response
    {
        // Only sanitize mutating requests to api/* routes
        if (! $request->isMethod('POST') && ! $request->isMethod('PUT') && ! $request->isMethod('PATCH')) {
            return $next($request);
        }

        if (! $request->is('api/*')) {
            return $next($request);
        }

        // Sanitize request input (POST data)
        if ($request->request->count() > 0) {
            $sanitized = $this->sanitizeArray($request->request->all());
            $request->request->replace($sanitized);
        }

        return $next($request);
    }

    /**
     * Recursively sanitize an array of input values.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeArray(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (in_array($key, self::SKIP_FIELDS, true)) {
                $sanitized[$key] = $value;

                continue;
            }

            $sanitized[$key] = is_array($value)
                ? $this->sanitizeArray($value)
                : $this->sanitizeValue($value);
        }

        return $sanitized;
    }

    /**
     * Sanitize a single scalar value.
     *
     * Output escaping is intentionally NOT performed here. HTML entity
     * encoding at the input layer corrupts legitimate user data (names,
     * addresses, technical terms with `<`, `>`, `&`, `"`, `'`). XSS
     * protection is the renderer's responsibility:
     *   - Backend: Laravel `e()` / Blade `{{ }}`
     *   - Frontend: Vue `{{ }}` interpolation (auto-escapes)
     */
    private function sanitizeValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        // 1. Strip HTML/JS tags (real XSS neutralization)
        // Removes <script>, <img onerror=...>, <svg onload=...>, etc.
        // Preserves text content inside tags (e.g. "alert(1)" remains after <script>alert(1)</script> is stripped)
        $value = strip_tags($value);

        // 2. Strip NULL bytes
        $value = str_replace("\x00", '', $value);

        // 3. Remove control characters (keep \n, \r, \t)
        $value = preg_replace(self::CONTROL_CHAR_PATTERN, '', $value) ?? $value;

        // 4. Trim whitespace
        $value = trim($value);

        return $value;
    }

    /**
     * Sanitize a filename to prevent XSS via Content-Disposition header injection.
     *
     * Strips HTML tags, removes control characters, and limits to safe characters.
     * Preserves the file extension.
     */
    public static function sanitizeFilename(string $filename): string
    {
        // 1. Strip NULL bytes
        $filename = str_replace("\x00", '', $filename);

        // 2. Strip HTML tags
        $filename = strip_tags($filename);

        // 3. Remove control characters
        $filename = preg_replace(self::CONTROL_CHAR_PATTERN, '', $filename) ?? $filename;

        // 4. Remove path traversal characters
        $filename = str_replace(['/', '\\', '..'], '', $filename);

        // 5. Keep only safe characters
        $filename = preg_replace(self::FILENAME_SAFE_PATTERN, '', $filename) ?? $filename;

        // 6. Trim and collapse multiple spaces/dots
        $filename = trim($filename);
        $filename = preg_replace('/\s+/', ' ', $filename);
        $filename = preg_replace('/\.{2,}/', '.', $filename);

        // 7. Limit length (keep extension intact)
        if (mb_strlen($filename) > 255) {
            $extension = pathinfo($filename, PATHINFO_EXTENSION);
            $basename = pathinfo($filename, PATHINFO_FILENAME);
            $maxBasename = 255 - (strlen($extension) > 0 ? strlen($extension) + 1 : 0);
            $filename = mb_substr($basename, 0, $maxBasename)
                .(strlen($extension) > 0 ? ".{$extension}" : '');
        }

        // 8. Don't return empty — fall back to 'file' if nothing remains
        return $filename !== '' ? $filename : 'file';
    }
}