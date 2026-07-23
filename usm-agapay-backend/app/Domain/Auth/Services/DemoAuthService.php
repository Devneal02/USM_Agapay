<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoAuthService
{
    public const PASSWORD = 'password';

    public function __construct(
        private readonly RoleSyncService $roleSyncService,
    ) {}

    private const USERS = [
        'client_1' => [
            'name' => 'Client 1',
            'email' => 'client1@email.test',
            'role' => 'client',
        ],
        'client_2' => [
            'name' => 'Client 2',
            'email' => 'client2@email.test',
            'role' => 'client',
        ],
        'service_staff_1' => [
            'name' => 'ARO Staff',
            'email' => 'aro.staff@email.test',
            'role' => 'service_staff',
        ],
        'service_staff_2' => [
            'name' => 'ICTO Staff',
            'email' => 'icto.staff@email.test',
            'role' => 'service_staff',
        ],
        'office_admin_1' => [
            'name' => 'ARO Office Admin',
            'email' => 'aro.admin@email.test',
            'role' => 'office_admin',
        ],
        'office_admin_2' => [
            'name' => 'ICTO Office Admin',
            'email' => 'icto.admin@email.test',
            'role' => 'office_admin',
        ],
        'system_admin' => [
            'name' => 'System Admin',
            'email' => 'system.admin@email.test',
            'role' => 'system_admin',
        ],
    ];

    public function userFor(string $role): User
    {
        $maxRetries = 3;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                return DB::transaction(function () use ($role): User {
                    $definition = self::USERS[$role] ?? null;
                    if (! $definition) {
                        throw new \InvalidArgumentException("Invalid demo account key: {$role}");
                    }

                    $actualRole = $definition['role'];

                    $user = User::query()->updateOrCreate(
                        ['email' => $definition['email']],
                        [
                            'name' => $definition['name'],
                            'email_verified_at' => now(),
                            'role' => $actualRole,
                            'status' => 'active',
                            'password' => Hash::make(self::PASSWORD),
                        ],
                    );

                    if (in_array($actualRole, ['service_staff', 'office_admin'], true)) {
                        $officeCode = str_ends_with($role, '_1') ? 'ARO' : 'ICTO';
                        $office = Office::where('code', $officeCode)->first();

                        if ($office) {
                            $user->offices()->sync([$office->id]);
                        }
                    }

                    $roleModel = Role::where('name', $actualRole)->first();
                    if ($roleModel) {
                        $this->roleSyncService->syncRole($user, $actualRole);
                    }

                    return $user->load('offices');
                });
            } catch (\PDOException $e) {
                if ($e->getCode() === '40001' && $attempt < $maxRetries) {
                    usleep(100000 * $attempt);
                    continue;
                }
                throw $e;
            }
        }

        throw new \RuntimeException('Demo login failed after retries due to database deadlock.');
    }
}
