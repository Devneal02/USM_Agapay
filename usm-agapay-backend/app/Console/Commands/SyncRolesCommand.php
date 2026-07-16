<?php

namespace App\Console\Commands;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Observers\UserObserver;
use App\Domain\Auth\Services\RoleSyncService;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class SyncRolesCommand extends Command
{
    protected $signature = 'rbac:sync-roles';

    protected $description = 'Audit and fix drift between the users.role column and Spatie model_has_roles';

    public function handle(RoleSyncService $roleSyncService): int
    {
        $this->info('Auditing role synchronization...');

        $driftCount = 0;
        $fixedCount = 0;

        UserObserver::withoutSync(function () use (&$driftCount, &$fixedCount, $roleSyncService): void {
            $users = User::with('roles')->cursor();

            foreach ($users as $user) {
                $spatieRoles = $user->getRoleNames()->all();

                $spatieMatchesColumn = in_array($user->role, $spatieRoles, true);
                $columnHasRole = Role::where('name', $user->role)->exists();
                $hasExactlyOneRole = count($spatieRoles) === 1;

                if ($spatieMatchesColumn && $columnHasRole && $hasExactlyOneRole) {
                    continue;
                }

                $driftCount++;

                $this->warn("  Drift: User {$user->id} ({$user->email}) — role column: '{$user->role}', Spatie roles: [" . implode(', ', $spatieRoles) . ']');

                if ($columnHasRole) {
                    $roleSyncService->syncRole($user, $user->role);
                    $fixedCount++;
                    $this->info("  Fixed: synced Spatie role to '{$user->role}'");
                } else {
                    $this->error("  Skipped: role '{$user->role}' does not exist in the roles table");
                }
            }
        });

        if ($driftCount === 0) {
            $this->info('No role drift detected. All users are synchronized.');
            return self::SUCCESS;
        }

        $this->info("Found {$driftCount} drift(s), fixed {$fixedCount}.");

        return $driftCount === $fixedCount ? self::SUCCESS : self::FAILURE;
    }
}