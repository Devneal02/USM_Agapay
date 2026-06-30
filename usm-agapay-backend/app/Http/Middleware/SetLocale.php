<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SetLocale
 *
 * Resolves the active application locale from the incoming request so that
 * validation/auth/password messages (and any other `__()`-driven strings)
 * render in the user's language.
 *
 * Header resolution (first match wins):
 *   1. `X-Locale`     — explicit override header sent by the frontend SPA
 *   2. `Accept-Language` — standard BCP-47 header with quality values
 *
 * Locale resolution rules:
 *   - Supported locales: `en` (English), `tl` (Tagalog), `ceb` (Cebuano/Bisaya)
 *   - `tl-PH` / `tl`         → `tl`
 *   - `ceb-PH` / `ceb` / `bisaya` → `ceb`
 *   - `en`, `en-US`, `en-PH`, or any English tag → `en`
 *   - Any other language tag → fall back to the app default (English)
 *   - No locale hint at all → fall back to the app default (English)
 *
 * The frontend's i18n store sends BCP-47 tags (`tl-PH`, `ceb-PH`, `en`) via
 * axios's `Accept-Language` header (see `frontend/src/services/api.js`).
 * The `X-Locale` header is an explicit override used when the SPA wants
 * to pin a locale that doesn't follow the standard BCP-47 shape (e.g.
 * the `bisaya` alias for Cebuano). Laravel's
 * `Request::getPreferredLanguage()` matches the request's accepted
 * languages against our supported short codes by primary subtag, so
 * `tl-PH` correctly resolves to `tl` and `ceb-PH` to `ceb`.
 *
 * Quality values are honored — a header like
 *   `ceb-PH;q=0.5, tl-PH;q=0.9, en;q=0.1`
 * resolves to `tl` because `tl-PH` has the highest q-value among matches.
 *
 * This middleware must run BEFORE the request reaches any FormRequest
 * validator, which is why it's registered as a prepended global middleware
 * in `bootstrap/app.php`. It does NOT require an authenticated user —
 * unauthenticated public auth routes (e.g. `POST /api/auth/token`) must
 * also be able to surface translated validation errors.
 */
class SetLocale
{
    /**
     * Locales the API knows how to translate. The first matching element of
     * the request's `Accept-Language` against this list wins.
     *
     * @var list<string>
     */
    public const SUPPORTED_LOCALES = ['tl', 'ceb', 'en'];

    /**
     * Primary-subtag aliases that resolve to a supported locale.
     * `bisaya` is the common informal name for Cebuano.
     *
     * @var array<string, string>
     */
    public const LOCALE_ALIASES = [
        'bisaya' => 'ceb',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        if ($locale !== null) {
            app()->setLocale($locale);
        }

        return $next($request);
    }

    /**
     * Pick the best-supported locale for this request, or null to use the
     * application's default. Centralising the resolution logic keeps the
     * middleware body minimal and makes the rules easy to unit-test.
     */
    private function resolveLocale(Request $request): ?string
    {
        // 1. Explicit `X-Locale` override header. The frontend SPA can pin
        //    a specific locale (including non-BCP-47 aliases like `bisaya`)
        //    without going through Accept-Language negotiation. Short
        //    codes (`tl`, `ceb`, `en`) and aliases are both supported.
        $explicit = $this->resolveExplicit($request->headers->get('X-Locale'));
        if ($explicit !== null) {
            return $explicit;
        }

        // 2. Standard `Accept-Language` BCP-47 header with quality values.
        $header = $request->headers->get('Accept-Language');

        if (! is_string($header) || $header === '') {
            return null;
        }

        $match = $request->getPreferredLanguage(self::SUPPORTED_LOCALES);

        // getPreferredLanguage returns the first supported locale even when
        // none of the request's accepted languages are supported (it just
        // returns the first element of the supported list). We only want to
        // switch the locale if the request actually asked for a supported
        // language, so cross-check the raw header.
        if (! $match || ! $this->headerMentionsLocale($header, $match)) {
            return null;
        }

        return $match;
    }

    /**
     * Resolve an explicit `X-Locale` value to a supported locale code.
     * Accepts short codes (`tl`, `ceb`, `en`) and aliases (`bisaya`).
     * Returns null if the header is missing/empty/unrecognised.
     */
    private function resolveExplicit(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $value = strtolower(trim($raw));

        if ($value === '') {
            return null;
        }

        if (in_array($value, self::SUPPORTED_LOCALES, true)) {
            return $value;
        }

        return self::LOCALE_ALIASES[$value] ?? null;
    }

    /**
     * Check whether the request's `Accept-Language` header actually
     * contains a language with the given primary subtag. Without this
     * guard, a request with `Accept-Language: fr-FR` (no supported tag)
     * would silently switch the locale to the first element of
     * `SUPPORTED_LOCALES` (`tl`).
     */
    private function headerMentionsLocale(string $header, string $shortCode): bool
    {
        $needle = strtolower($shortCode);

        foreach (explode(',', $header) as $part) {
            $tag = trim(explode(';', $part, 2)[0]);
            $tag = strtolower($tag);

            if ($tag === $needle || str_starts_with($tag, $needle.'-')) {
                return true;
            }
        }

        return false;
    }
}
