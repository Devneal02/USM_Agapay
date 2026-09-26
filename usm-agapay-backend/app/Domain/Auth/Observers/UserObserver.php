<?php

namespace App\Domain\Auth\Observers;

use App\Domain\Auth\Models\User;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\Models\Role;

/**
 * UserObserver
 *
 * Safety net that automatically synchronises the Spatie role pivot
 * whenever the denormalised `role` column on the `users` table changes
 * outside the canonical {@see RoleSyncService} path — e.g. direct SQL
 * edits, artisan tinker, or future code that sets the column directly.
 *
 * The observer intentionally calls only Spatie's `syncRoles()` (which
 * touches the `model_has_roles` pivot, not the `users` row) so no
 * recursive `saved` event is fired.
 *
 * Set {@see UserObserver::$disableSync} to true around seeders and
 * batch imports where the observer should stay silent.
 */
class UserObserver
{
    /**
     * When true the observer does not re-sync roles.
     * Used by seeders and bulk importers.
     */
    public static bool $disableSync = false;

    public function saved(User $user): void
    {
        if ($user->wasChanged('status') && ($user->isSuspended() || $user->isDisabled())) {
            $user->tokens()->delete();
            PersonalAccessToken::where('name', 'impersonation:'.$user->id)->delete();
        }

        if (self::$disableSync) {
            return;
        }

        // Eloquent's wasChanged() is only populated for updates, never for a
        // freshly created model, so also sync when the model was just created.
        if (! $user->wasRecentlyCreated && ! $user->wasChanged('role')) {
            return;
        }

        if ($user->role === null) {
            return;
        }

        // Pivot-only sync — does NOT call $user->save(), so no recursion.
        if (Role::where('name', $user->role)->exists()) {
            $user->syncRoles([$user->role]);
        }
    }

    /**
     * Execute a callback with the observer's auto-sync disabled.
     */
    public static function withoutSync(callable $callback): mixed
    {
        $previous = self::$disableSync;
        self::$disableSync = true;

        try {
            return $callback();
        } finally {
            self::$disableSync = $previous;
        }
    }
}
