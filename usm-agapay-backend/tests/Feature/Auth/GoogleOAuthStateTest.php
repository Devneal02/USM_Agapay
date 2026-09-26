<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\Services\OAuthFlow;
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
        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === OAuthFlow::COOKIE);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame('/api/auth', $cookie->getPath());
        $this->assertSame(hash('sha256', $cookie->getValue()), Cache::get("oauth_state:{$query['state']}")['binding']);
        $this->assertStringNotContainsString($cookie->getValue(), $response->json('redirect_url'));
    }

    public function test_google_callback_rejects_missing_or_invalid_oauth_state(): void
    {
        $spaBase = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');
        $this->get('/api/auth/google/callback?state=invalid')
            ->assertRedirect("{$spaBase}/login?error=oauth_state");
    }
}
