<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $officeMap = DB::table('offices')->pluck('id', 'code')->toArray();

        $users = [
            ['name' => 'QA Service Staff 1', 'email' => 'qa.staff1@usm.test', 'role' => 'service_staff', 'office_code' => 'REG'],
            ['name' => 'QA Service Staff 2', 'email' => 'qa.staff2@usm.test', 'role' => 'service_staff', 'office_code' => 'ICT'],
            ['name' => 'QA Office Admin 1', 'email' => 'qa.office.admin1@usm.test', 'role' => 'office_admin', 'office_code' => 'REG'],
            ['name' => 'QA Office Admin 2', 'email' => 'qa.office.admin2@usm.test', 'role' => 'office_admin', 'office_code' => 'ICT'],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'email_verified_at' => $now,
                    'password' => Hash::make('password'),
                    'role' => $user['role'],
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        User::query()
            ->whereIn('email', array_column($users, 'email'))
            ->get()
            ->each(function (User $user) use ($users, $officeMap): void {
                if (Role::where('name', $user->role)->exists()) {
                    $user->syncRoles([$user->role]);
                }

                $definition = collect($users)->firstWhere('email', $user->email);
                $officeId = $definition ? ($officeMap[$definition['office_code']] ?? null) : null;

                if ($officeId) {
                    DB::table('office_staff')->updateOrInsert(
                        ['user_id' => $user->id, 'office_id' => $officeId],
                        ['user_id' => $user->id, 'office_id' => $officeId],
                    );
                }
            });
    }
}
