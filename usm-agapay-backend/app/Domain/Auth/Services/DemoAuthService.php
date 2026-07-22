<?php

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationQuestion;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeSchedule;
use App\Domain\Service\Models\Service;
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
            'name' => 'QA Client 1',
            'email' => 'qa.client1@usm.test',
            'role' => 'client',
        ],
        'client_2' => [
            'name' => 'QA Client 2',
            'email' => 'qa.client2@usm.test',
            'role' => 'client',
        ],
        'service_staff_1' => [
            'name' => 'QA Service Staff 1',
            'email' => 'qa.staff1@usm.test',
            'role' => 'service_staff',
        ],
        'service_staff_2' => [
            'name' => 'QA Service Staff 2',
            'email' => 'qa.staff2@usm.test',
            'role' => 'service_staff',
        ],
        'office_admin_1' => [
            'name' => 'QA Office Admin 1',
            'email' => 'qa.office.admin1@usm.test',
            'role' => 'office_admin',
        ],
        'office_admin_2' => [
            'name' => 'QA Office Admin 2',
            'email' => 'qa.office.admin2@usm.test',
            'role' => 'office_admin',
        ],
        'system_admin' => [
            'name' => 'QA System Admin',
            'email' => 'qa.system.admin@usm.test',
            'role' => 'system_admin',
        ],
    ];

    public function userFor(string $role): User
    {
        $maxRetries = 3;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                return DB::transaction(function () use ($role): User {
                    $registrar = $this->ensureRegistrarCatalog();
                    $ict = $this->ensureIctCatalog();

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
                        if (str_ends_with($role, '_1')) {
                            $user->offices()->sync([$registrar->id]);
                        } elseif (str_ends_with($role, '_2')) {
                            $user->offices()->sync([$ict->id]);
                        } else {
                            $allOfficeIds = Office::query()->pluck('id')->toArray();
                            $user->offices()->sync($allOfficeIds);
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

    private function ensureRegistrarCatalog(): Office
    {
        $office = Office::query()->updateOrCreate(
            ['code' => 'REG'],
            [
                'name' => 'Office of the University Registrar',
                'description' => 'Handles client records, certificates, enrollment verification, and transcript requests.',
                'active' => true,
            ],
        );

        $template = EvaluationTemplate::query()->firstOrCreate(
            [
                'office_id' => $office->id,
                'name' => 'Default Service Evaluation',
            ],
            [
                'description' => 'Standard evaluation for completed university service requests.',
                'active' => true,
            ],
        );

        EvaluationQuestion::query()->firstOrCreate(
            [
                'template_id' => $template->id,
                'question_text' => 'How satisfied are you with the service?',
            ],
            [
                'question_type' => 'five_star',
                'sort_order' => 1,
                'required' => true,
            ],
        );

        Service::query()->updateOrCreate(
            [
                'office_id' => $office->id,
                'name' => 'Transcript of Records Request',
            ],
            [
                'description' => 'Request official academic transcript records for employment, scholarship, or graduate admission.',
                'arta_classification' => 'simple',
                'priority_level' => 'medium',
                'active' => true,
                'evaluation_template_id' => $template->id,
            ],
        );

        Service::query()->updateOrCreate(
            [
                'office_id' => $office->id,
                'name' => 'Certificate of Enrollment',
            ],
            [
                'description' => 'Request certification that confirms current enrollment status.',
                'arta_classification' => 'simple',
                'priority_level' => 'low',
                'active' => true,
                'evaluation_template_id' => $template->id,
            ],
        );

        $this->ensureOfficeSchedules($office->id);

        return $office;
    }

    private function ensureIctCatalog(): Office
    {
        $office = Office::query()->updateOrCreate(
            ['code' => 'ICT'],
            [
                'name' => 'Information and Communications Technology Office',
                'description' => 'Handles account access, connectivity, and university technology support.',
                'active' => true,
            ],
        );

        Service::query()->updateOrCreate(
            [
                'office_id' => $office->id,
                'name' => 'USM Account Access Support',
            ],
            [
                'description' => 'Request help for Google account, email, portal, or password access concerns.',
                'arta_classification' => 'complex',
                'priority_level' => 'high',
                'active' => true,
            ],
        );

        $this->ensureOfficeSchedules($office->id);

        return $office;
    }

    private function ensureOfficeSchedules(int $officeId): void
    {
        for ($day = 0; $day <= 6; $day++) {
            $isSunday = ($day === 0);
            $isSaturday = ($day === 6);
            OfficeSchedule::query()->firstOrCreate(
                ['office_id' => $officeId, 'day_of_week' => $day],
                [
                    'open_time'  => $isSunday ? null : '08:00:00',
                    'close_time' => $isSunday ? null : ($isSaturday ? '12:00:00' : '17:00:00'),
                    'is_closed'  => $isSunday,
                ],
            );
        }
    }
}
