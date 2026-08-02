<?php

namespace App\Domain\Auth\Observers;

use App\Domain\Auth\Models\User;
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

    /**
     * Sync the role pivot when a user is created with a `role`.
     *
     * On create, `wasChanged('role')` reports no changes (Laravel 13 clears
     * the dirty state after insert), so the update path below never fires
     * for new users and their Spatie role pivot would stay empty — breaking
     * every `permission:` middleware check. A dedicated `created` handler
     * covers the insert exactly once.
     */
    public function created(User $user): void
    {
        $this->syncRolePivot($user);
    }

    public function saved(User $user): void
    {
        if (self::$disableSync) {
            return;
        }

        if ($user->role === null) {
            return;
        }

        if (! $user->wasChanged('role')) {
            return;
        }

        $this->syncRolePivot($user);
    }

    private function syncRolePivot(User $user): void
    {
        if (self::$disableSync) {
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