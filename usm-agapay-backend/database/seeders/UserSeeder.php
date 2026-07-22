<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $normalizeUser = function (array $user) use ($now): array {
            return array_merge([
                'google_id' => null,
                'email_verified_at' => null,
                'password' => null,
                'role' => 'client',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ], $user);
        };

        $qaUsers = [
            [
                'name' => 'System Admin',
                'email' => 'system.admin@email.test',
                'email_verified_at' => $now,
                'password' => Hash::make('password'),
                'role' => 'system_admin',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Client 1',
                'email' => 'client1@email.test',
                'email_verified_at' => $now,
                'password' => Hash::make('password'),
                'role' => 'client',
                'status' => 'active',
                'created_at' => $now->copy()->subDays(10),
                'updated_at' => $now,
            ],
            [
                'name' => 'Client 2',
                'email' => 'client2@email.test',
                'email_verified_at' => $now,
                'password' => Hash::make('password'),
                'role' => 'client',
                'status' => 'active',
                'created_at' => $now->copy()->subDays(5),
                'updated_at' => $now,
            ],
        ];

        foreach (array_map($normalizeUser, $qaUsers) as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                $user,
            );
        }

        User::query()
            ->whereIn('email', array_column($qaUsers, 'email'))
            ->get()
            ->each(function (User $user): void {
                if (Role::where('name', $user->role)->exists()) {
                    $user->syncRoles([$user->role]);
                }
            });
    }
}
