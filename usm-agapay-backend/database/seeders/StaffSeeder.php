<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // ── Get all offices and role mapping ─────────────────────────────────
        $offices = DB::table('offices')->get();
        $roleMap = DB::table('roles')->pluck('id', 'slug');

        $usersToInsert = [];
        $userRolesToInsert = [];
        $officeStaffToInsert = [];

        // Helper function to prepare user record
        $createUser = function ($name, $email, $role) use ($now, &$usersToInsert) {
            $usersToInsert[] = [
                'name'              => $name,
                'email'             => $email,
                'email_verified_at' => $now,
                'password'          => Hash::make('password'),
                'role'              => $role,
                'status'            => 'active',
                'created_at'        => $now,
                'updated_at'        => $now,
            ];
        };

        // 1. QA / Demo Users (Ensuring they are pre-seeded and properly associated)
        $createUser('QA Service Staff 1', 'qa.staff1@usm.test', 'service_staff');
        $createUser('QA Service Staff 2', 'qa.staff2@usm.test', 'service_staff');
        $createUser('QA Office Admin 1', 'qa.office.admin1@usm.test', 'office_admin');
        $createUser('QA Office Admin 2', 'qa.office.admin2@usm.test', 'office_admin');

        // 2. Fixed Staff from old UserSeeder
        $createUser('Maria Santos', 'maria.santos@usm.edu.ph', 'service_staff');
        $createUser('Jose Reyes', 'jose.reyes@usm.edu.ph', 'service_staff');
        $createUser('Ana Dela Cruz', 'ana.delacruz@usm.edu.ph', 'service_staff');
        $createUser('Ricardo Mendoza', 'ricardo.mendoza@usm.edu.ph', 'service_staff');
        $createUser('Lourdes Garcia', 'lourdes.garcia@usm.edu.ph', 'service_staff');
        $createUser('Julio Office Admin', 'office.admin@usm.edu.ph', 'office_admin');
        $createUser('Elena Office Admin', 'elena.admin@usm.edu.ph', 'office_admin');

        $faker = \Faker\Factory::create();

        // 3. Structured Office Staff (Admin + 2 Staff members per office)
        // Also adding 5 additional random service staff and 1 extra admin per office for testing
        foreach ($offices as $office) {
            $code = strtolower($office->code);
            $officeName = $office->name;

            // Office Admin 1
            $createUser(
                "{$officeName} Admin 1",
                "{$code}.admin1@usm.edu.ph",
                'office_admin'
            );
            
            // Office Admin 2 (Extra for testing assignment)
            $createUser(
                $faker->name() . " (Admin)",
                "{$code}.admin2@usm.edu.ph",
                'office_admin'
            );

            // Fixed Service Staff 1 & 2
            $createUser(
                "{$officeName} Staff 1",
                "{$code}.staff1@usm.edu.ph",
                'service_staff'
            );

            $createUser(
                "{$officeName} Staff 2",
                "{$code}.staff2@usm.edu.ph",
                'service_staff'
            );
            
            // Random Service Staff (5 per office)
            for ($i = 3; $i <= 7; $i++) {
                $createUser(
                    $faker->name(),
                    "{$code}.staff{$i}@usm.edu.ph",
                    'service_staff'
                );
            }
        }

        // Insert all users into DB
        foreach ($usersToInsert as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                $user
            );
        }

        // Fetch inserted users to map their IDs
        $emailsInserted = array_column($usersToInsert, 'email');
        $dbUsers = DB::table('users')->whereIn('email', $emailsInserted)->get();
        $officeMap = $offices->pluck('id', 'code')->toArray();

        foreach ($dbUsers as $user) {
            $email = $user->email;
            $role = $user->role;

            // Assign role in pivot table
            if (isset($roleMap[$role])) {
                $userRolesToInsert[] = [
                    'user_id' => $user->id,
                    'role_id' => $roleMap[$role],
                ];
            }

            // Assign to office in pivot table
            $officeId = null;

            // QA users go to specific offices to match DemoAuthService
            if ($email === 'qa.staff1@usm.test' || $email === 'qa.office.admin1@usm.test') {
                $officeId = $officeMap['REG'] ?? null;
            } elseif ($email === 'qa.staff2@usm.test' || $email === 'qa.office.admin2@usm.test') {
                $officeId = $officeMap['ICT'] ?? null;
            }
            // Fixed staff distribution (fallback/legacy compatibility)
            elseif (in_array($email, [
                'maria.santos@usm.edu.ph', 'jose.reyes@usm.edu.ph', 'ana.delacruz@usm.edu.ph',
                'ricardo.mendoza@usm.edu.ph', 'lourdes.garcia@usm.edu.ph',
                'office.admin@usm.edu.ph', 'elena.admin@usm.edu.ph'
            ])) {
                // Distribute legacy staff deterministically
                $legacyEmails = [
                    'maria.santos@usm.edu.ph', 'jose.reyes@usm.edu.ph', 'ana.delacruz@usm.edu.ph',
                    'ricardo.mendoza@usm.edu.ph', 'lourdes.garcia@usm.edu.ph',
                    'office.admin@usm.edu.ph', 'elena.admin@usm.edu.ph'
                ];
                $idx = array_search($email, $legacyEmails);
                $officeCodes = ['REG', 'OSA', 'FAO', 'ITS', 'LIB', 'HSU', 'HRMO'];
                $code = $officeCodes[$idx % count($officeCodes)];
                $officeId = $officeMap[$code] ?? null;
            }
            // Structured staff matching '[code].adminX@...' or '[code].staffX@...'
            elseif (preg_match('/^([a-z]+)\.(admin\d+|staff\d+)@usm\.edu\.ph$/', $email, $matches)) {
                $code = strtoupper($matches[1]);
                $officeId = $officeMap[$code] ?? null;
            }

            if ($officeId) {
                $officeStaffToInsert[] = [
                    'user_id'   => $user->id,
                    'office_id' => $officeId,
                ];
            }
        }

        // Insert role mappings
        foreach ($userRolesToInsert as $pivot) {
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $pivot['user_id'], 'role_id' => $pivot['role_id']],
                $pivot
            );
        }

        // Insert office assignments
        foreach ($officeStaffToInsert as $pivot) {
            DB::table('office_staff')->updateOrInsert(
                ['user_id' => $pivot['user_id'], 'office_id' => $pivot['office_id']],
                $pivot
            );
        }
    }
}
