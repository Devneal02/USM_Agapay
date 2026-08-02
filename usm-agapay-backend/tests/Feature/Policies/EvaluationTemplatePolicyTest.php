<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class EvaluationTemplatePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_any_is_allowed_for_system_admin_only(): void
    {
        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('viewAny', EvaluationTemplate::class),
                "Role [{$role}] must not viewAny evaluation templates."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('viewAny', EvaluationTemplate::class),
            'System admin should be allowed to viewAny evaluation templates.'
        );

        $this->assertFalse(
            Gate::allows('viewAny', EvaluationTemplate::class),
            'Unauthenticated guests must not viewAny evaluation templates.'
        );
    }

    public function test_view_is_allowed_for_system_admin_only(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $template = $this->createTemplate($office);

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('view', $template),
                "Role [{$role}] must not view evaluation templates."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('view', $template),
            'System admin should be allowed to view evaluation templates.'
        );
    }

    public function test_create_is_allowed_for_system_admin_only(): void
    {
        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('create', EvaluationTemplate::class),
                "Role [{$role}] must not create evaluation templates."
            );
        }

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('create', EvaluationTemplate::class),
            'System admin should be allowed to create evaluation templates.'
        );
    }

    public function test_update_is_allowed_for_system_admin_only(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $template = $this->createTemplate($office);

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('update', $template),
            'System admin should be allowed to update any evaluation template.'
        );

        // Office admins hold no evaluations.template.edit permission.
        $managingAdmin = User::factory()->create(['role' => 'office_admin']);
        $managingAdmin->offices()->attach($office);
        $this->assertFalse(
            Gate::forUser($managingAdmin)->allows('update', $template),
            'Office admin must not update evaluation templates.'
        );

        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($office);
        $client = User::factory()->create(['role' => 'client']);
        $this->assertFalse(Gate::forUser($staff)->allows('update', $template));
        $this->assertFalse(Gate::forUser($client)->allows('update', $template));
    }

    public function test_delete_is_allowed_for_system_admin_only(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $template = $this->createTemplate($office);

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('delete', $template),
            'System admin should be allowed to delete any evaluation template.'
        );

        $managingAdmin = User::factory()->create(['role' => 'office_admin']);
        $managingAdmin->offices()->attach($office);
        $this->assertFalse(
            Gate::forUser($managingAdmin)->allows('delete', $template),
            'Office admin must not delete evaluation templates.'
        );

        $staff = User::factory()->create(['role' => 'service_staff']);
        $staff->offices()->attach($office);
        $client = User::factory()->create(['role' => 'client']);
        $this->assertFalse(Gate::forUser($staff)->allows('delete', $template));
        $this->assertFalse(Gate::forUser($client)->allows('delete', $template));
    }

    private function createOffice(string $name, string $code): Office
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
