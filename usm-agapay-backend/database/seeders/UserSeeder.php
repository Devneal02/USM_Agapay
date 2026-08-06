<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $users = [
            [
                'name'   => 'Client 1',
                'email'  => 'client1@email.test',
                'role'   => 'client',
                'office' => null,
            ],
            [
                'name'   => 'Client 2',
                'email'  => 'client2@email.test',
                'role'   => 'client',
                'office' => null,
            ],
            [
                'name'   => 'ARO Staff',
                'email'  => 'aro.staff@email.test',
                'role'   => 'service_staff',
                'office' => 'ARO',
            ],
            [
                'name'   => 'ICTO Staff',
                'email'  => 'icto.staff@email.test',
                'role'   => 'service_staff',
                'office' => 'ICTO',
            ],
            [
                'name'   => 'ARO Office Admin',
                'email'  => 'aro.admin@email.test',
                'role'   => 'office_admin',
                'office' => 'ARO',
            ],
            [
                'name'   => 'ICTO Office Admin',
                'email'  => 'icto.admin@email.test',
                'role'   => 'office_admin',
                'office' => 'ICTO',
            ],
            [
                'name'   => 'System Admin',
                'email'  => 'system.admin@email.test',
                'role'   => 'system_admin',
                'office' => null,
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

        $this->pruneNonSeededUsers($users);
    }

    /**
     * The only users that should exist in the system are the seeded demo
     * accounts above.  Any other account (e.g. leftover QA/demo users from
     * older seeds) is removed so re-seeding always results in exactly the
     * seeded set.  Accounts that still own tickets or other business data
     * are kept and reported so their data is never orphaned.
     *
     * @param  array<int, array{name: string, email: string, role: string, office: string|null}>  $users
     */
    private function pruneNonSeededUsers(array $users): void
    {
        $seedEmails = array_column($users, 'email');

        User::query()
            ->whereNotIn('email', $seedEmails)
            ->get()
            ->each(function (User $user): void {
                if ($this->hasDependentData($user)) {
                    $this->command?->warn(
                        "Skipped removing user {$user->email}: they still own tickets or other dependent records."
                    );

                    return;
                }

                DB::table('personal_access_tokens')
                    ->where('tokenable_id', $user->id)
                    ->where('tokenable_type', User::class)
                    ->delete();

                DB::table('model_has_roles')
                    ->where('model_id', $user->id)
                    ->where('model_type', User::class)
                    ->delete();

                $user->delete();
            });
    }

    /**
     * Check whether a user has rows in any business table that would be
     * orphaned if the user were hard-deleted.  FKs that cascade or set null
     * (office_staff, audit_logs.actor_id) are intentionally not checked.
     */
    private function hasDependentData(User $user): bool
    {
        $checks = [
            'tickets' => 'client_id',
            'ticket_comments' => 'user_id',
            'ticket_attachments' => 'user_id',
            'ticket_claims' => 'claimed_by',
            'ticket_assignments' => 'staff_id',
            'ticket_transfers' => 'transferred_by',
            'ticket_activities' => 'actor_id',
            'notifications' => 'user_id',
        ];

        foreach ($checks as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            if (DB::table($table)->where($column, $user->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
