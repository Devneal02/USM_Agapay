<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\DTOs\GoogleUserDTO;
use App\Domain\Auth\Services\GoogleAuthService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
 *      browser to the SPA at /auth/callback?code=<oauth_code>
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
        Cache::put("oauth_state:{$state}", ['mode' => $mode], now()->addMinutes(10));

        /** @var string $url */
        $url = Socialite::driver('google')
            ->stateless()
            ->with(['state' => $state])
            ->redirect()
            ->getTargetUrl();

        return response()->json(['redirect_url' => $url]);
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
        $spaBase = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');

        $state = (string) $request->query('state', '');

        if (! preg_match('/\A[A-Za-z0-9]{64}\z/', $state)) {
            return redirect("{$spaBase}/auth/error?reason=oauth_state");
        }

        $stateData = Cache::pull("oauth_state:{$state}");

        if (! $stateData) {
            return redirect("{$spaBase}/auth/error?reason=oauth_state");
        }

        $mode = $stateData['mode'] ?? 'login';

        // ── 1. Exchange Google code for user data ────────────────────────
        try {
            $socialiteUser = Socialite::driver('google')->stateless()->user();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Google OAuth failed: ' . $e->getMessage(), ['exception' => $e]);
            return redirect("{$spaBase}/auth/error?reason=oauth_failed");
        }

        // ── 2. Find or register local user based on mode ─────────────────
        $dto = GoogleUserDTO::fromSocialite($socialiteUser);

        try {
            if ($mode === 'signup') {
                $user = $this->authService->register($dto);
            } else {
                $user = $this->authService->find($dto);

                if (! $user) {
                    return redirect("{$spaBase}/auth/error?reason=no_account");
                }
            }
        } catch (\RuntimeException $e) {
            $message = urlencode($e->getMessage());

            return redirect("{$spaBase}/auth/error?reason=conflict&message={$message}");
        }

        // ── 3. Account status gate ────────────────────────────────────────
        if ($user->isSuspended()) {
            return redirect("{$spaBase}/auth/error?reason=suspended");
        }

        if ($user->isDisabled()) {
            return redirect("{$spaBase}/auth/error?reason=disabled");
        }

        // ── 4. Mint a one-time oauth_code and cache it for 60 seconds ─────
        $code = Str::random(64);

        Cache::put(
            "oauth_code:{$code}",
            [
                'user_id' => $user->id,
                'warning' => $user->isWarning(),
            ],
            now()->addSeconds(60),
        );

        // ── 5. Redirect SPA to the callback page to complete the exchange ─
        return redirect("{$spaBase}/auth/callback?code={$code}");
    }
}
