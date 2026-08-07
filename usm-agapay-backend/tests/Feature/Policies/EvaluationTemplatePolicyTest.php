<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Evaluation template policy surface:
 *   view, createTemplate, editTemplate, deleteTemplate, assignTemplate.
 *
 * No viewAny/create/update/delete abilities exist on this policy. All
 * evaluations.* permissions are granted solely to system_admin, so
 * templates are system-admin managed. Users are created with a `role`
 * column and the UserObserver auto-syncs the Spatie role.
 */
class EvaluationTemplatePolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_view_requires_the_evaluations_view_permission(): void
    {
        $template = $this->createTemplate($this->createOffice());

        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('view', $template));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('view', $template));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('view', $template));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('view', $template));
    }

    public function test_create_template_requires_the_template_create_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('createTemplate', EvaluationTemplate::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('createTemplate', EvaluationTemplate::class));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('createTemplate', EvaluationTemplate::class));
    }

    public function test_assign_template_requires_the_template_assign_permission(): void
    {
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('assignTemplate', EvaluationTemplate::class));
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('assignTemplate', EvaluationTemplate::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('assignTemplate', EvaluationTemplate::class));
    }

    public function test_edit_and_delete_template_require_the_template_permissions(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $template = $this->createTemplate($office);

        // Only system admin holds the template edit/delete permissions.
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('editTemplate', $template));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('deleteTemplate', $template));

        // Office admins lack the permissions even when they manage the office.
        $managingAdmin = $this->user('office_admin', $office);
        $this->assertFalse(Gate::forUser($managingAdmin)->allows('editTemplate', $template));
        $this->assertFalse(Gate::forUser($managingAdmin)->allows('deleteTemplate', $template));

        $staff = $this->user('service_staff', $office);
        $this->assertFalse(Gate::forUser($staff)->allows('editTemplate', $template));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('editTemplate', $template));
    }

    private function user(string $role, ?Office $office = null): User
    {
        $user = User::factory()->create(['role' => $role]);
        if ($office !== null) {
            $user->offices()->attach($office);
        }
        return $user;
    }

    private function createOffice(string $name = 'Registrar', string $code = 'REG'): Office
    {
        return Office::create([
            'name' => $name,
            'code' => $code,
            'description' => "{$name} description.",
            'active' => true,
        ]);
    }

    private function createTemplate(Office $office): EvaluationTemplate
    {
        return EvaluationTemplate::create([
            'office_id' => $office->id,
            'name' => 'Default Template',
            'description' => 'Default evaluation template.',
            'active' => true,
        ]);
    }
}
