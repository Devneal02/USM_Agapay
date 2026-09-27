<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\DTOs\GoogleUserDTO;
use App\Domain\Auth\Services\GoogleAuthService;
use App\Domain\Auth\Services\OAuthFlow;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * GoogleController
 *
 * Handles the two legs of the Google OAuth flow.
 *
 * Flow:
 *   1. Frontend calls GET /api/auth/google/redirect → receives { redirect_url }
 *   2. User consents on Google → Google redirects to /api/auth/google/callback
 *   3. Callback exchanges code with Google, finds/creates user, status-checks,
 *      stores a one-time oauth_code in cache (TTL 60 s), and redirects the
 *      browser to the SPA at /login?code=<oauth_code>
 *   4. SPA reads the code and POSTs to /api/auth/token (AuthController@issueToken)
 *      to exchange it for a Sanctum token.
 *
 * Using a one-time cache code instead of embedding the token directly in the
 * redirect URL keeps the token out of the browser history and server logs.
 */
class GoogleController extends Controller
{
    public function __construct(private readonly GoogleAuthService $authService) {}

    /**
     * GET /api/auth/google/redirect
     *
     * Returns the Google OAuth redirect URL as JSON so the Vue SPA can
     * navigate to it (window.location.href = data.redirect_url).
     *
     * Accepts an optional `mode` query param: "login" (default) or "signup".
     * The mode is stored alongside the OAuth state so the callback knows
     * whether to find an existing user or register a new one.
     */
    public function redirect(Request $request): JsonResponse
    {
        $mode = in_array($request->input('mode', 'login'), ['login', 'signup'], true)
            ? $request->input('mode', 'login')
            : 'login';

        $state = Str::random(64);
        $browserSecret = Str::random(64);
        $cookie = OAuthFlow::COOKIE.'_'.$state;
        Cache::put("oauth_state:{$state}", [
            'mode' => $mode,
            'binding' => hash('sha256', $browserSecret),
            'cookie' => $cookie,
        ], now()->addMinutes(10));

        /** @var string $url */
        $url = Socialite::driver('google')
            ->stateless()
            ->with(['state' => $state])
            ->redirect()
            ->getTargetUrl();

        return response()->json(['redirect_url' => $url])->cookie(
            $cookie,
            $browserSecret, 10, '/api/auth', null,
            $request->isSecure() || app()->environment('production'), true, false, 'lax',
        );
    }

    /**
     * GET /api/auth/google/callback
     *
     * Called by Google after the user consents.  Validates the OAuth payload,
     * finds/creates the user, checks account status, then redirects to the
     * SPA with a short-lived code that the SPA exchanges for a Sanctum token.
     */
    public function callback(Request $request): RedirectResponse
    {
        $spaBase = rtrim(config('services.google.frontend_url'), '/');

        $state = (string) $request->query('state', '');

        if (! preg_match('/\A[A-Za-z0-9]{64}\z/', $state)) {
            return redirect("{$spaBase}/login?error=oauth_state");
        }

        $stateData = app(OAuthFlow::class)->consume("oauth_state:{$state}", $request);

        if (! $stateData) {
            return redirect("{$spaBase}/login?error=oauth_state");
        }

        $mode = $stateData['mode'] ?? 'login';

        // ── 1. Exchange Google code for user data ────────────────────────
        $oauthStart = microtime(true);

        Log::info('Google OAuth: starting Socialite user()', [
            'mode' => $mode,
        ]);

        try {
            $socialiteUser = Socialite::driver('google')->stateless()->user();

            Log::info('Google OAuth: Socialite user() completed', [
                'elapsed_seconds' => round(microtime(true) - $oauthStart, 3),
            ]);
        } catch (\Throwable $e) {
            Log::error('Google OAuth: Socialite user() failed', [
                'elapsed_seconds' => round(microtime(true) - $oauthStart, 3),
                'exception_class' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return redirect("{$spaBase}/login?error=oauth_failed");
        }

        // ── 2. Find or register local user based on mode ─────────────────
        $dto = GoogleUserDTO::fromSocialite($socialiteUser);

        $authStart = microtime(true);

        Log::info('Google OAuth: starting local auth service', [
            'mode' => $mode,
        ]);

        try {
            if ($mode === 'signup') {
                $user = $this->authService->register($dto);
            } else {
                $user = $this->authService->find($dto);

                if (! $user) {
                    return redirect("{$spaBase}/login?error=account_not_found");
                }
            }
        } catch (\RuntimeException $e) {
            return redirect("{$spaBase}/login?error=account_exists");
        }

        Log::info('Google OAuth: local auth service completed', [
            'elapsed_seconds' => round(microtime(true) - $authStart, 3),
        ]);

        // ── 3. Account status gate ────────────────────────────────────────
        if ($user->isSuspended()) {
            return redirect("{$spaBase}/login?error=suspended");
        }

        if ($user->isDisabled()) {
            return redirect("{$spaBase}/login?error=disabled");
        }

        // ── 4. Mint a one-time oauth_code and cache it for 60 seconds ─────
        $code = Str::random(64);

        Cache::put(
            "oauth_code:{$code}",
            [
                'user_id' => $user->id,
                'warning' => $user->isWarning(),
                'binding' => $stateData['binding'],
                'cookie' => $stateData['cookie'] ?? OAuthFlow::COOKIE,
            ],
            now()->addSeconds(60),
        );

        // ── 5. Redirect SPA to the login page to complete the exchange ─
        Log::info('Google OAuth: callback completed', [
            'total_seconds' => round(microtime(true) - $oauthStart, 3),
            'mode' => $mode,
        ]);

        return redirect("{$spaBase}/login?code={$code}");
    }
}
