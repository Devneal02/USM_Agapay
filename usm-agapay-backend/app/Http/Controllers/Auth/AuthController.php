<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\DemoAuthService;
use App\Domain\Auth\Services\GoogleAuthService;
use App\Domain\Auth\Services\OAuthFlow;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * AuthController
 *
 * Handles Sanctum token issuance, revocation, and user profile retrieval.
 *
 * Endpoints:
 *   POST /api/auth/token   — exchange an oauth_code (from GoogleController)
 *                            for a Sanctum bearer token
 *   POST /api/auth/logout  — revoke the current token
 *   GET  /api/auth/me      — return authenticated user profile
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly GoogleAuthService $authService,
        private readonly DemoAuthService $demoAuth,
    ) {}

    /**
     * POST /api/auth/token
     *
     * Exchanges the short-lived oauth_code (written by GoogleController) for
     * a Sanctum personal-access token.
     *
     * Request body: { "code": "<64-char random string>" }
     *
     * Responses:
     *   200 { token, user, warning }
     *   400 { message } — missing or malformed code
     *   410 { message } — code expired or already used
     *   403 { message } — account suspended or disabled
     */
    public function issueToken(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'size:64']]);

        $cacheKey = "oauth_code:{$request->code}";
        $payload = app(OAuthFlow::class)->consume($cacheKey, $request);

        if (! $payload) {
            return response()->json(
                ['message' => __('OAuth code is invalid or has expired. Please sign in again.')],
                410,
            );
        }

        /** @var User|null $user */
        $user = User::find($payload['user_id']);

        if (! $user) {
            Log::warning('Auth: token exchange for missing user', ['user_id' => $payload['user_id'], 'ip' => $request->ip()]);

            return response()->json(['message' => __('User account not found.')], 404);
        }

        // Re-check status in case it changed between redirect and token exchange
        if ($user->isSuspended()) {
            Log::warning('Auth: suspended account login attempt', ['user_id' => $user->id, 'email' => $user->email, 'ip' => $request->ip()]);

            return response()->json(
                ['message' => __('Account suspended.')],
                403,
            );
        }

        if ($user->isDisabled()) {
            Log::warning('Auth: disabled account login attempt', ['user_id' => $user->id, 'email' => $user->email, 'ip' => $request->ip()]);

            return response()->json(
                ['message' => __('Account disabled. Contact administrator.')],
                403,
            );
        }

        // A user is only considered to have completed the first-time consent
        // flow once they actually accept the documents (LegalDocumentService
        // sets consent_prompted = true on acceptance). Merely possessing a
        // token must NOT mark them as prompted, otherwise the consent gate is
        // silently skipped on first sign-in for anyone who never consented.
        $token = $this->authService->issueToken($user);

        return response()->json([
            'token' => $token,
            'warning' => $payload['warning'] ?? false,
            'user' => self::formatUser($user->load('offices')),
        ])->withoutCookie($payload['cookie'] ?? OAuthFlow::COOKIE, '/api/auth');
    }

    /**
     * POST /api/auth/login
     *
     * Authenticates a user using email and password.
     */
    public function login(Request $request): JsonResponse
    {
        $emergency = ! app()->environment(['local', 'testing']);
        abort_if($emergency && ! config('auth.emergency_login_enabled'), 404);

        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        /** @var User|null $user */
        $user = User::where('email', $request->email)->first();

        if (! $user || ! $user->password || ! Hash::check($request->password, $user->password)
            || ($emergency && ! $user->isSystemAdmin())) {
            return response()->json(['message' => __('Invalid credentials.')], 401);
        }

        if ($user->isSuspended()) {
            Log::warning('Auth: suspended account login attempt', ['user_id' => $user->id, 'email' => $user->email, 'ip' => $request->ip()]);

            return response()->json(
                ['message' => __('Account suspended.')],
                403,
            );
        }

        if ($user->isDisabled()) {
            Log::warning('Auth: disabled account login attempt', ['user_id' => $user->id, 'email' => $user->email, 'ip' => $request->ip()]);

            return response()->json(
                ['message' => __('Account disabled. Contact administrator.')],
                403,
            );
        }

        // We can reuse the GoogleAuthService's token issuer or just generate one natively.
        // GoogleAuthService::issueToken calls $user->createToken('auth-token') basically.
        $token = $this->authService->issueToken($user);
        if ($emergency) {
            app(AuditLogger::class)->log(
                action: 'auth.emergency_login', module: 'Authentication',
                entityType: 'User', entityId: (string) $user->id,
                description: 'System administrator signed in through the emergency password API',
                actor: $user, request: $request,
            );
        }

        return response()->json([
            'token' => $token,
            'warning' => $user->isWarning(),
            'user' => self::formatUser($user->load('offices')),
        ]);
    }

    /**
     * POST /api/auth/logout
     *
     * Revokes the token that was used to authenticate this request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('Logged out successfully.')]);
    }

    /**
     * POST /api/auth/pulse
     *
     * Lightweight signal from the SPA that the user is actively interacting
     * with the application. Touches the current token's `last_used_at` so the
     * idle session timeout (`EnsureSessionActive`) does not revoke it.
     *
     * This endpoint is ONLY called on real user input (keyboard/mouse/touch),
     * never by background polling or websocket traffic — those must not reset
     * the idle clock. It intentionally does NOT extend the absolute token
     * lifespan (`sanctum.expiration`).
     */
    public function pulse(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        return response()->json(null, 204);
    }

    public function demo(Request $request): JsonResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $data = $request->validate([
            'role' => ['required', Rule::in([
                'client_1', 'client_2',
                'service_staff_1', 'service_staff_2',
                'office_admin_1', 'office_admin_2',
                'system_admin',
            ])],
        ]);

        $user = $this->demoAuth->userFor($data['role']);

        return response()->json([
            'token' => $this->authService->issueToken($user),
            'warning' => false,
            'user' => self::formatUser($user->load('offices')),
            'credentials' => [
                'email' => $user->email,
                'password' => DemoAuthService::PASSWORD,
            ],
        ]);
    }

    /**
     * GET /api/auth/me
     *
     * Returns the authenticated user's profile, including:
     *   - Base user fields
     *   - role (string enum)
     *   - office assignments (if service_staff, office_admin, or system_admin)
     *   - warning flag (if status = 'warning')
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load('offices');

        $data = self::formatUser($user);
        $data['impersonator'] = null;
        $tokenName = (string) $user->currentAccessToken()?->name;
        if (str_starts_with($tokenName, 'impersonation:')) {
            $actor = User::find((int) substr($tokenName, strlen('impersonation:')));
            $data['impersonator'] = $actor ? $actor->only(['id', 'name', 'email']) : null;
        }

        return response()->json($data);
    }

    /**
     * PUT /api/auth/me
     *
     * Updates the authenticated user's profile information.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+\s().-]+$/'],
            'college_program' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update($data);
        $user->load('offices');

        return response()->json(self::formatUser($user));
    }

    /**
     * POST /api/auth/me/avatar
     *
     * Uploads an avatar image and saves the path to the user.
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'max:5120'], // Max 5MB
        ]);

        /** @var User $user */
        $user = $request->user();

        // Delete old avatar if exists
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar_path' => $path]);
        $user->load('offices');

        return response()->json(self::formatUser($user));
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    /**
     * Build the user payload sent to the frontend.
     * Consistent shape between issueToken and me.
     */
    public static function formatUser(User $user): array
    {
        $rolePermissions = $user->getPermissionsViaRoles()->pluck('name')->values()->all();
        $directPermissions = $user->getDirectPermissions()->pluck('name')->values()->all();

        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'college_program' => $user->college_program,
            'avatar_url' => $user->avatarUrl(),
            'role' => $user->role,
            'presentation_profile' => $user->roles()
                ->where('name', $user->role)
                ->value('presentation_profile') ?? 'CLIENT',
            'status' => $user->status,
            'warning' => $user->isWarning(),
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            'direct_permissions' => $directPermissions,
            'role_permissions' => $rolePermissions,
            'created_at' => $user->created_at?->toISOString(),
        ];

        // Membership is independent of role: clients and custom roles may also
        // be assigned an office and granted office-management permissions.
        $data['offices'] = $user->relationLoaded('offices')
            ? $user->offices->map(fn ($o) => [
                'id' => $o->id,
                'name' => $o->name,
                'code' => $o->code ?? null,
            ])->values()->all()
            : [];

        return $data;
    }
}
