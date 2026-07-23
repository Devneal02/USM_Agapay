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

        $users = [
            [
                'name'     => 'Client 1',
                'email'    => 'client1@email.test',
                'role'     => 'client',
                'office'   => null,
            ],
            [
                'name'     => 'Client 2',
                'email'    => 'client2@email.test',
                'role'     => 'client',
                'office'   => null,
            ],
            [
                'name'     => 'ARO Staff',
                'email'    => 'aro.staff@email.test',
                'role'     => 'service_staff',
                'office'   => 'ARO',
            ],
            [
                'name'     => 'ICTO Staff',
                'email'    => 'icto.staff@email.test',
                'role'     => 'service_staff',
                'office'   => 'ICTO',
            ],
            [
                'name'     => 'ARO Office Admin',
                'email'    => 'aro.admin@email.test',
                'role'     => 'office_admin',
                'office'   => 'ARO',
            ],
            [
                'name'     => 'ICTO Office Admin',
                'email'    => 'icto.admin@email.test',
                'role'     => 'office_admin',
                'office'   => 'ICTO',
            ],
            [
                'name'     => 'System Admin',
                'email'    => 'system.admin@email.test',
                'role'     => 'system_admin',
                'office'   => null,
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                [
                    'name'              => $user['name'],
                    'email'             => $user['email'],
                    'email_verified_at' => $now,
                    'password'          => Hash::make('password'),
                    'role'              => $user['role'],
                    'status'            => 'active',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ],
            );
        }

        $officeMap = DB::table('offices')->pluck('id', 'code')->toArray();

        User::query()
            ->whereIn('email', array_column($users, 'email'))
            ->get()
            ->each(function (User $user) use ($users, $officeMap): void {
                if (Role::where('name', $user->role)->exists()) {
                    $user->syncRoles([$user->role]);
                }

                $definition = collect($users)->firstWhere('email', $user->email);
                $officeId = $definition && $definition['office']
                    ? ($officeMap[$definition['office']] ?? null)
                    : null;

                if ($officeId) {
                    DB::table('office_staff')->updateOrInsert(
                        ['user_id' => $user->id, 'office_id' => $officeId],
                        ['user_id' => $user->id, 'office_id' => $officeId],
                    );
                }
            });
    }
}
