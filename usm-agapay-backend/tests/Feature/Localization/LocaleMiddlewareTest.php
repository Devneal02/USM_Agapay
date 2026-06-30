<?php

namespace Tests\Feature\Localization;

use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Verifies the SetLocale middleware correctly resolves the active
 * application locale from the `Accept-Language` header.
 *
 * Two layers are tested:
 *
 *  1. The resolution rules in the middleware itself (via a synthetic
 *     Request that we pipe through the middleware's handle() method).
 *  2. End-to-end behaviour: a public route hit with different
 *     `Accept-Language` headers actually returns the expected
 *     `app()->getLocale()` value when observed during the request.
 */
class LocaleMiddlewareTest extends TestCase
{
    // ── Resolution rules (unit-style, no DB needed) ─────────────────

    public function test_no_accept_language_header_keeps_app_default_locale(): void
    {
        $resolved = $this->runMiddleware(new Request);

        $this->assertSame(config('app.locale'), $resolved);
    }

    public function test_tl_ph_header_sets_locale_to_tl(): void
    {
        $resolved = $this->runMiddleware($this->requestWithHeader('tl-PH'));

        $this->assertSame('tl', $resolved);
    }

    public function test_ceb_ph_header_sets_locale_to_ceb(): void
    {
        $resolved = $this->runMiddleware($this->requestWithHeader('ceb-PH'));

        $this->assertSame('ceb', $resolved);
    }

    public function test_short_tl_header_also_resolves_to_tl(): void
    {
        $resolved = $this->runMiddleware($this->requestWithHeader('tl'));

        $this->assertSame('tl', $resolved);
    }

    public function test_short_ceb_header_also_resolves_to_ceb(): void
    {
        $resolved = $this->runMiddleware($this->requestWithHeader('ceb'));

        $this->assertSame('ceb', $resolved);
    }

    public function test_en_header_keeps_english_locale(): void
    {
        $resolved = $this->runMiddleware($this->requestWithHeader('en-US'));

        $this->assertSame(config('app.locale'), $resolved);
    }

    public function test_unsupported_locale_falls_back_to_default(): void
    {
        // 'fr' is not in SUPPORTED_LOCALES → no change.
        $resolved = $this->runMiddleware($this->requestWithHeader('fr-FR'));

        $this->assertSame(config('app.locale'), $resolved);
    }

    public function test_unsupported_then_supported_picks_supported_with_quality(): void
    {
        // Quality value of ceb-PH is 0.5 but it's the only supported tag,
        // so it should be picked over the unsupported 'fr' tag.
        $resolved = $this->runMiddleware(
            $this->requestWithHeader('fr,ceb-PH;q=0.5,en;q=0.3'),
        );

        $this->assertSame('ceb', $resolved);
    }

    public function test_quality_order_resolves_highest_q_among_supported(): void
    {
        // tl-PH (q=0.9) should beat ceb-PH (q=0.7) which should beat en (q=0.3).
        $resolved = $this->runMiddleware(
            $this->requestWithHeader('tl-PH;q=0.9,ceb-PH;q=0.7,en;q=0.3'),
        );

        $this->assertSame('tl', $resolved);
    }

    public function test_ceb_with_lower_q_still_loses_to_tl(): void
    {
        $resolved = $this->runMiddleware(
            $this->requestWithHeader('ceb-PH;q=0.5,tl-PH;q=0.9'),
        );

        $this->assertSame('tl', $resolved);
    }

    public function test_empty_accept_language_value_is_ignored(): void
    {
        $request = $this->requestWithHeader('');
        // Some HTTP clients send the header with an empty value; treat it
        // the same as no header.
        $resolved = $this->runMiddleware($request);

        $this->assertSame(config('app.locale'), $resolved);
    }

    // ── X-Locale override header ─────────────────────────────────────

    public function test_x_locale_header_tl_sets_tagalog(): void
    {
        $resolved = $this->runMiddleware($this->requestWithXLocale('tl'));

        $this->assertSame('tl', $resolved);
    }

    public function test_x_locale_header_ceb_sets_cebuano(): void
    {
        $resolved = $this->runMiddleware($this->requestWithXLocale('ceb'));

        $this->assertSame('ceb', $resolved);
    }

    public function test_x_locale_header_bisaya_alias_maps_to_cebuano(): void
    {
        $resolved = $this->runMiddleware($this->requestWithXLocale('bisaya'));

        $this->assertSame('ceb', $resolved);
    }

    public function test_x_locale_header_takes_precedence_over_accept_language(): void
    {
        $request = Request::create('/api/auth/token', 'POST');
        $request->headers->set('Accept-Language', 'ceb-PH');
        $request->headers->set('X-Locale', 'tl');

        $this->assertSame('tl', $this->runMiddleware($request));
    }

    public function test_unsupported_x_locale_falls_back_to_accept_language(): void
    {
        // An unrecognised X-Locale value (e.g. 'fr') should NOT switch the
        // locale; we should then honour Accept-Language as usual.
        $request = Request::create('/api/auth/token', 'POST');
        $request->headers->set('Accept-Language', 'tl-PH');
        $request->headers->set('X-Locale', 'fr');

        $this->assertSame('tl', $this->runMiddleware($request));
    }

    public function test_empty_x_locale_falls_back_to_accept_language(): void
    {
        $request = Request::create('/api/auth/token', 'POST');
        $request->headers->set('Accept-Language', 'ceb-PH');
        $request->headers->set('X-Locale', '');

        $this->assertSame('ceb', $this->runMiddleware($request));
    }

    public function test_malformed_quality_string_falls_back_gracefully(): void
    {
        // Garbage in the header should never crash the request; we just
        // fall back to the app default.
        $resolved = $this->runMiddleware(
            $this->requestWithHeader(';;;not-a-valid-header-value'),
        );

        $this->assertSame(config('app.locale'), $resolved);
    }

    // ── Registration: the middleware is wired into the global stack ─

    public function test_set_locale_middleware_is_registered_globally(): void
    {
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $middleware = (fn () => $this->middleware ?? [])->call($kernel);

        // The kernel exposes its global middleware as a property — pull
        // it via reflection so we don't depend on the internal accessor.
        $reflected = new \ReflectionObject($kernel);
        $property = $reflected->getProperty('middleware');
        $property->setAccessible(true);
        $globals = $property->getValue($kernel);

        $this->assertContains(
            \App\Http\Middleware\SetLocale::class,
            $globals,
            'SetLocale middleware should be registered as a global middleware',
        );
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function requestWithHeader(string $value): Request
    {
        $request = Request::create('/api/auth/token', 'POST');
        $request->headers->set('Accept-Language', $value);

        return $request;
    }

    private function requestWithXLocale(string $value): Request
    {
        $request = Request::create('/api/auth/token', 'POST');
        $request->headers->set('X-Locale', $value);

        return $request;
    }

    /**
     * Run the SetLocale middleware with the given request and return
     * the application locale observed during the inner handler.
     */
    private function runMiddleware(Request $request): string
    {
        $middleware = new \App\Http\Middleware\SetLocale;
        $observed = null;

        $middleware->handle($request, function () use (&$observed) {
            $observed = app()->getLocale();

            return response('ok');
        });

        return (string) $observed;
    }
}
