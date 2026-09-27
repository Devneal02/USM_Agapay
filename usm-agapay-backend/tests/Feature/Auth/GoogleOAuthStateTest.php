<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\Services\OAuthFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GoogleOAuthStateTest extends TestCase
{
    public function test_google_redirect_includes_cached_oauth_state(): void
    {
        $response = $this->getJson('/api/auth/google/redirect')
            ->assertOk();

        parse_str(parse_url($response->json('redirect_url'), PHP_URL_QUERY), $query);

        $this->assertArrayHasKey('state', $query);
        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9]{64}\z/', $query['state']);
        $this->assertTrue(Cache::has("oauth_state:{$query['state']}"));
        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === OAuthFlow::COOKIE.'_'.$query['state']);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame('/api/auth', $cookie->getPath());
        $this->assertSame(hash('sha256', $cookie->getValue()), Cache::get("oauth_state:{$query['state']}")['binding']);
        $this->assertStringNotContainsString($cookie->getValue(), $response->json('redirect_url'));
    }

    public function test_google_callback_rejects_missing_or_invalid_oauth_state(): void
    {
        config(['services.google.frontend_url' => 'https://portal.example.test/']);
        $spaBase = 'https://portal.example.test';
        $this->get('/api/auth/google/callback?state=invalid')
            ->assertRedirect("{$spaBase}/login?error=oauth_state");
    }

    public function test_overlapping_login_attempts_keep_independent_browser_bindings(): void
    {
        $attempts = [];
        $cookies = [];
        foreach (['login', 'signup'] as $mode) {
            $response = $this->getJson('/api/auth/google/redirect?mode='.$mode)->assertOk();
            parse_str(parse_url($response->json('redirect_url'), PHP_URL_QUERY), $query);
            foreach ($response->headers->getCookies() as $cookie) {
                $cookies[$cookie->getName()] = $cookie->getValue();
            }
            $attempts[$mode] = 'oauth_state:'.$query['state'];
        }
        $this->assertCount(2, $cookies);
        $request = Request::create('/api/auth/google/callback', 'GET', [], $cookies);
        foreach ($attempts as $mode => $key) {
            $this->assertSame($mode, app(OAuthFlow::class)->consume($key, $request)['mode']);
            $this->assertNull(app(OAuthFlow::class)->consume($key, $request));
        }
    }
}
