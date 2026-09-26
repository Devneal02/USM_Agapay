<?php

namespace Database\Seeders;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** First-admin bootstrap; never resets or promotes an existing account. */
class SystemAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) config('system-admin.email'));
        $password = (string) config('system-admin.password');
        if ($email === '' || $password === '') {
            $this->command?->warn('SystemAdminSeeder skipped: provide SYSTEM_ADMIN_EMAIL and SYSTEM_ADMIN_PASSWORD through deployment secrets.');

            return;
        }

        // This catalog seeder resets permissions. Call it ONLY on an empty catalog.
        if (! Role::exists() && ! Permission::exists()) {
            $this->call(RolePermissionSeeder::class);
        }

        DB::transaction(function () use ($email, $password): void {
            $role = Role::where('name', 'system_admin')->where('guard_name', 'web')->lockForUpdate()->first();
            if (! $role) {
                throw new RuntimeException('The role catalog is incomplete. Restore it before bootstrapping; do not reset production permissions.');
            }
            if (User::role('system_admin', 'web')->exists() || User::where('role', 'system_admin')->exists()) {
                $this->command?->warn('SystemAdminSeeder skipped: a system administrator already exists. No credentials or account status were changed.');

                return;
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 16) {
                throw new RuntimeException('Use a valid Google account email and a recovery password of at least 16 characters.');
            }
            if (User::where('email', $email)->exists()) {
                throw new RuntimeException('That email already belongs to a user. Use audited administrator recovery; bootstrap will not overwrite it.');
            }

            $user = User::withoutEvents(fn () => User::create([
                'name' => config('system-admin.name', 'System Administrator'),
                'email' => $email,
                'role' => 'system_admin',
                'status' => 'active',
                'password' => Hash::make($password),
            ]));
            $user->syncRoles([$role]);

            // Operator labels are deployment-supplied attribution, not identity proof.
            // Never log passwords, tokens, or other secrets.
            AuditLog::create([
                'id' => (string) Str::uuid(),
                'actor_id' => null,
                'action' => 'system_admin.bootstrapped',
                'module' => 'Access Control',
                'description' => 'Created the first system administrator via SystemAdminSeeder',
                'entity_type' => 'User',
                'entity_id' => (string) $user->id,
                'payload' => [
                    'email' => $email,
                    'operator' => config('system-admin.operator') ?: (getenv('USERNAME') ?: getenv('USER') ?: 'unknown'),
                    'host' => gethostname() ?: 'unknown',
                    'source' => 'SystemAdminSeeder',
                ],
                'created_at' => now(),
            ]);
            $this->command?->info('First system administrator created. Sign in at /login using the matching Google account.');
        });
    }
}
