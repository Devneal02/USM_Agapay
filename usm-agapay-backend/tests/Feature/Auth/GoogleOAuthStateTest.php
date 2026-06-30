<?php

namespace Tests\Feature\Auth;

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
    }

    public function test_google_callback_rejects_missing_or_invalid_oauth_state(): void
    {
        $spaBase = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');
        $this->get('/api/auth/google/callback?state=invalid')
            ->assertRedirect("{$spaBase}/auth/error?reason=oauth_state");
    }
}
