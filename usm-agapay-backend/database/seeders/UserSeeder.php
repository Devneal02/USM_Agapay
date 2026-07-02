<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $normalizeUser = function (array $user) use ($now) {
            return array_merge([
                'google_id'         => null,
                'email_verified_at' => null,
                'password'          => null,
                'role'              => 'client',
                'status'            => 'active',
                'created_at'        => $now,
                'updated_at'        => $now,
            ], $user);
        };
        $fixedUsers = [
            [
                'name'              => 'System Administrator',
                'email'             => 'admin@usm.edu.ph',
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => 'system_admin',
                'status'            => 'active',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ];

        foreach (array_map($normalizeUser, $fixedUsers) as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                $user,
            );
        }

        // ── QA Clients ────────────────────────────────────────────────────────
        $qaUsers = [
            [
                'name'              => 'QA Client One',
                'email'             => 'qa.client1@usm.test',
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => 'client',
                'status'            => 'active',
                'created_at'        => $now->subDays(10),
                'updated_at'        => $now,
            ],
            [
                'name'              => 'QA Client Two',
                'email'             => 'qa.client2@usm.test',
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => 'client',
                'status'            => 'active',
                'created_at'        => $now->subDays(5),
                'updated_at'        => $now,
            ],
        ];

        // ── A warned/suspended client for edge-case testing ──────────────────
        $problemUsers = [
            [
                'name'              => 'Problem Reporter',
                'email'             => 'problem.client@client.usm.edu.ph',
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => 'client',
                'status'            => 'warning',
                'created_at'        => $now->subDays(90),
                'updated_at'        => $now,
            ],
            [
                'name'              => 'Suspended Client',
                'email'             => 'suspended.client@client.usm.edu.ph',
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => 'client',
                'status'            => 'suspended',
                'created_at'        => $now->subDays(120),
                'updated_at'        => $now,
            ],
        ];

        foreach (array_map($normalizeUser, array_merge($qaUsers, $problemUsers)) as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                $user,
            );
        }

        // ── Assign roles via user_roles pivot ────────────────────────────────
        $roleMap = DB::table('roles')->pluck('id', 'slug');

        $adminIds  = DB::table('users')->where('role', 'system_admin')->pluck('id');
        $clientIds = DB::table('users')->where('role', 'client')->pluck('id');

        $pivotRows = [];

        foreach ($adminIds as $id) {
            $pivotRows[] = ['user_id' => $id, 'role_id' => $roleMap['system_admin']];
        }
        foreach ($clientIds as $id) {
            $pivotRows[] = ['user_id' => $id, 'role_id' => $roleMap['client']];
        }

        foreach ($pivotRows as $pivot) {
            DB::table('user_roles')->updateOrInsert($pivot, $pivot);
        }
    }
}
