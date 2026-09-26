<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\DTOs\GoogleUserDTO;
use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use App\Events\NotificationSent;
use Illuminate\Support\Str;

/**
 * GoogleAuthService
 *
 * Handles the "find" and "register" logic that runs after a successful Google
 * OAuth callback.
 *
 * Rules implemented:
 *  - Login mode   → find existing user by google_id or email; reject unknown users.
 *  - Register mode → create user with role = 'client' if not found; reject duplicates.
 *  - Re-login     → find by google_id first, then fall back to email.
 *                   If matched by email but google_id was null, back-fill it.
 */
class GoogleAuthService
{
    public function __construct(
        private readonly RoleSyncService $roleSyncService,
    ) {}

    /**
     * Find an existing user from the Google payload.
     *
     * Returns null if no matching user is found.
     */
    public function find(GoogleUserDTO $dto): ?User
    {
        if (! $dto->emailVerified || $dto->googleId === '' || $dto->email === '') {
            return null;
        }
        // 1  Try to find by google_id (most reliable — handles email changes)
        $user = User::where('google_id', $dto->googleId)->first();

        // 2  Fall back to email lookup (account merge for pre-existing accounts)
        if (! $user) {
            $user = User::where('email', $dto->email)->first();

            if ($user && $user->google_id && $user->google_id !== $dto->googleId) {
                return null;
            }
            if ($user) {
                // Back-fill google_id so future lookups are faster
                // Compare-and-set prevents concurrent linking from replacing an identity.
                User::whereKey($user->id)->whereNull('google_id')->update([
                    'google_id' => $dto->googleId,
                    'google_avatar_url' => $dto->avatar,
                ]);
                $user->refresh();
                if ($user->google_id !== $dto->googleId) {
                    return null;
                }
            }
        } else {
            // Refresh avatar URL on every login so it stays current
            if ($dto->avatar && $user->google_avatar_url !== $dto->avatar) {
                $user->update(['google_avatar_url' => $dto->avatar]);
            }
        }

        if ($user && ! $user->hasRole($user->role)) {
            $this->roleSyncService->syncRole($user, $user->role);
        }

        return $user;
    }

    /**
     * Register a new user from the Google payload.
     *
     * Creates a client account.  Throws if the email is already taken.
     */
    public function register(GoogleUserDTO $dto): User
    {
        if (! $dto->emailVerified || $dto->googleId === '' || $dto->email === '') {
            throw new \RuntimeException('A verified Google identity is required.');
        }
        // Block if email already in use
        if (User::where('email', $dto->email)->exists()) {
            throw new \RuntimeException(
                'An account with this email already exists. Please sign in instead.'
            );
        }

        $user = User::create([
            'google_id' => $dto->googleId,
            'name' => $dto->name,
            'email' => $dto->email,
            'email_verified_at' => now(),
            'google_avatar_url' => $dto->avatar,
            'role' => 'client',
            'status' => 'active',
            'consent_prompted' => false,
        ]);
        $user->assignRole('client');

        $notification = Notification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'type' => 'user.welcome',
            'data' => [
                'action' => 'user_welcome',
                'title' => 'Welcome to Agapay!',
                'message' => "Hello {$user->name}, welcome to USM Agapay! You can now submit service requests and track their progress.",
            ],
        ]);

        event(new NotificationSent($notification));

        return $user;
    }

    /**
     * Issue a Sanctum personal-access token for the given user.
     *
     * The token carries an explicit absolute expiry (defaulting to
     * `config('sanctum.expiration')`) so the lifespan is server-controlled
     * rather than left to the framework default. Idle-session revocation is
     * handled separately by the `session.active` middleware + `/auth/pulse`.
     *
     * @return string The plaintext token to send to the client.
     */
    public function issueToken(User $user): string
    {
        // Revoke all previous tokens to enforce single-session per user
        // (comment out if you want multi-device support)
        // $user->tokens()->delete();

        $expiresAt = now()->addMinutes((int) config('sanctum.expiration', 60 * 24 * 7));

        return $user->createToken('agapay-spa', ['*'], $expiresAt)->plainTextToken;
    }
}
