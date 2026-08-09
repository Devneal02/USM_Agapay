<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * SystemAdminSeeder
 *
 * Creates or updates the System Administrator account used by the dedicated
 * non-Google login (POST /api/admin/login).
 *
 * Idempotent by design:
 *  - Credentials come from env/config (SYSTEM_ADMIN_EMAIL / SYSTEM_ADMIN_PASSWORD),
 *    never from hardcoded values.
 *  - Re-running upserts by email instead of creating duplicates.
 *  - The user is assigned the existing Spatie `system_admin` role — no new
 *    role, no admin flag.
 *  - Skips with a console warning when the env values are not set.
 */
class SystemAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('system-admin.email');
        $password = config('system-admin.password');

        if (! $email || ! $password) {
            $this->command?->warn(
                'SystemAdminSeeder skipped: set SYSTEM_ADMIN_EMAIL and SYSTEM_ADMIN_PASSWORD in .env.'
            );

            return;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => config('system-admin.name', 'System Administrator'),
                'email_verified_at' => now(),
                'role' => 'system_admin',
                'status' => 'active',
                'password' => Hash::make($password),
            ],
        );

        if (Role::where('name', 'system_admin')->exists()) {
            $user->syncRoles(['system_admin']);
        }
    }
}
