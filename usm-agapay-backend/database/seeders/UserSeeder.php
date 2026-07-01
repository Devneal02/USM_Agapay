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
        // ── QA Demo Accounts ────────────────────────────────────────────────────────
        $qaUsers = [
            [
                'name'              => 'QA System Admin',
                'email'             => 'qa.system.admin@usm.test',
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => 'system_admin',
                'status'            => 'active',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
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

        DB::table('users')->insert(array_map($normalizeUser, $qaUsers));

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

        DB::table('user_roles')->insert($pivotRows);
    }
}
