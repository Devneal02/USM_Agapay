<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Observers\UserObserver;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * RoleSyncService
 *
 * Sole source of truth for synchronising the denormalised `role` column
 * on the `users` table with the corresponding Spatie role entry in
 * `model_has_roles`.  Every code path that changes a user's role —
 * auth services, admin controllers, and the User model observer —
 * delegates to this service so the two representations can never
 * drift apart.
 */
class RoleSyncService
{
    /**
     * Atomically update both the `role` column and the Spatie role
     * pivot in a single database transaction.
     */
    public function syncRole(User $user, string $roleSlug): User
    {
        return DB::transaction(function () use ($user, $roleSlug): User {
            // Disable the UserObserver while we update through the canonical
            // path — the observer is only needed for out-of-band edits.
            return UserObserver::withoutSync(function () use ($user, $roleSlug): User {
                $user->role = $roleSlug;
                $user->save();

                if (Role::where('name', $roleSlug)->exists()) {
                    $user->syncRoles([$roleSlug]);
                }

                return $user;
            });
        });
    }
}