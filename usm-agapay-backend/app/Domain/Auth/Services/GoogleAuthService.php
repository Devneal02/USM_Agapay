<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\DTOs\GoogleUserDTO;
use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * GoogleAuthService
 *
 * Handles the "find or create" logic that runs after a successful Google
 * OAuth callback.
 *
 * Rules implemented:
 *  - First login  → create user with role = 'client', mark email as verified.
 *  - Re-login     → find by google_id first, then fall back to email.
 *                   If matched by email but google_id was null, back-fill it.
 */
class GoogleAuthService
{
    public function __construct(
        private readonly RoleSyncService $roleSyncService,
    ) {}
    /**
     * Find an existing user or create a new one from the Google payload.
     *
     */
    public function findOrCreate(GoogleUserDTO $dto): User
    {
        // 1️⃣  Try to find by google_id (most reliable — handles email changes)
        $user = User::where('google_id', $dto->googleId)->first();

        // 2️⃣  Fall back to email lookup (account merge for pre-existing accounts)
        if (! $user) {
            $user = User::where('email', $dto->email)->first();

            if ($user) {
                // Back-fill google_id so future lookups are faster
                $user->update([
                    'google_id'         => $dto->googleId,
                    'google_avatar_url' => $dto->avatar,
                ]);
            }
        } else {
            // Refresh avatar URL on every login so it stays current
            if ($dto->avatar && $user->google_avatar_url !== $dto->avatar) {
                $user->update(['google_avatar_url' => $dto->avatar]);
            }
        }

        // 3️⃣  First login — create a new account
        if (! $user) {

            $user = User::create([
                'google_id'          => $dto->googleId,
                'name'               => $dto->name,
                'email'              => $dto->email,
                'email_verified_at'  => now(),  // Google-verified email
                'google_avatar_url'  => $dto->avatar,
                'role'               => 'client',   // default; admin upgrades manually
                'status'             => 'active',
            ]);
            $user->assignRole('client');
        } else {
            // Ensure existing users have their Spatie role synced with the role column
            if (! $user->hasRole($user->role)) {
                $this->roleSyncService->syncRole($user, $user->role);
            }
        }

        return $user;
    }

    /**
     * Issue a Sanctum personal-access token for the given user.
     *
     * @return string  The plaintext token to send to the client.
     */
    public function issueToken(User $user): string
    {
        // Revoke all previous tokens to enforce single-session per user
        // (comment out if you want multi-device support)
        // $user->tokens()->delete();

        return $user->createToken('agapay-spa')->plainTextToken;
    }
}
