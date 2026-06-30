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

        DB::table('users')->insert(array_map($normalizeUser, $fixedUsers));

        // ── Client clients ──────────────────────────────────────────────────
        $clientFirstNames = ['Juan', 'Carla', 'Miguel', 'Sofia', 'Rafael', 'Pia', 'Marco', 'Isabela', 'Luis', 'Kristine', 'Aaron', 'Trisha', 'Patrick', 'Camille', 'Edward'];
        $clientLastNames  = ['Bautista', 'Villanueva', 'Torres', 'Flores', 'Castro', 'Ramos', 'Aquino', 'Ocampo', 'Navarro', 'Soriano', 'Pascual', 'Aguilar', 'Santiago', 'Luna', 'Padilla'];

        $clientUsers = [];
        for ($i = 0; $i < 20; $i++) {
            $first = $clientFirstNames[$i % count($clientFirstNames)];
            $last  = $clientLastNames[$i % count($clientLastNames)];
            $idx   = str_pad($i + 1, 4, '0', STR_PAD_LEFT);
            $clientUsers[] = [
                'name'              => "$first $last",
                'email'             => strtolower("{$first}.{$last}{$idx}@client.usm.edu.ph"),
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => 'client',
                'status'            => 'active',
                'created_at'        => $now->subDays(rand(1, 180)),
                'updated_at'        => $now,
            ];
        }

        // ── Alumni clients ───────────────────────────────────────────────────
        $alumniUsers = [];
        for ($i = 0; $i < 5; $i++) {
            $first = $clientFirstNames[($i + 5) % count($clientFirstNames)];
            $last  = $clientLastNames[($i + 7) % count($clientLastNames)];
            $idx   = str_pad($i + 1, 4, '0', STR_PAD_LEFT);
            $alumniUsers[] = [
                'name'              => "$first $last",
                'email'             => strtolower("{$first}.alumni{$idx}@alumni.usm.edu.ph"),
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => 'client',
                'status'            => 'active',
                'created_at'        => $now->subDays(rand(30, 365)),
                'updated_at'        => $now,
            ];
        }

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

        DB::table('users')->insert(array_map($normalizeUser, array_merge($clientUsers, $alumniUsers, $problemUsers)));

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
