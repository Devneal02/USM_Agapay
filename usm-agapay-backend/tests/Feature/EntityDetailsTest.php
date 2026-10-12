<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\PermissionDependencyService;
use App\Domain\Office\Models\Office;
use App\Domain\Service\Models\Service;
use App\Domain\Ticket\Models\Ticket;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EntityDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function office(string $code = 'REG'): Office
    {
        return Office::create(['name' => $code, 'code' => $code, 'active' => true]);
    }

    public function test_details_require_authentication_and_both_view_permissions(): void
    {
        $target = User::factory()->create();
        $office = $this->office();
        foreach (["users/{$target->id}" => 'users', "offices/{$office->id}" => 'offices'] as $path => $group) {
            $this->getJson("/api/$path/details")->assertUnauthorized();
        }
        $actor = User::factory()->create(['role' => 'client']);
        $actor->syncRoles([]);
        Sanctum::actingAs($actor);
        foreach (["users/{$target->id}" => 'users', "offices/{$office->id}" => 'offices'] as $path => $group) {
            $actor->syncPermissions(["$group.view"]);
            $this->getJson("/api/$path/details")->assertForbidden();
            $actor->syncPermissions(["$group.view.details"]);
            $this->getJson("/api/$path/details")->assertForbidden();
            $actor->syncPermissions(["$group.view", "$group.view.details"]);
            $this->getJson("/api/$path/details")->assertOk();
        }
    }

    public function test_user_details_are_minimal_and_include_the_assigned_office(): void
    {
        $actor = User::factory()->create(['role' => 'system_admin']);
        $target = User::factory()->create(['role' => 'client']);
        $office = $this->office();
        $target->offices()->attach($office);
        Sanctum::actingAs($actor);
        $this->getJson("/api/users/{$target->id}/details")->assertOk()
            ->assertJsonPath('data.office.id', $office->id)
            ->assertJsonPath('data.name', $target->name)
            ->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.google_id')
            ->assertJsonMissingPath('data.direct_permissions');
        $target->offices()->detach();
        $this->getJson("/api/users/{$target->id}/details")->assertJsonPath('data.office', null);
    }

    public function test_office_counts_use_current_office_and_schedule_has_its_own_permission(): void
    {
        $office = $this->office();
        $other = $this->office('OTHER');
        $actor = User::factory()->create(['role' => 'client']);
        $actor->syncRoles([]);
        $actor->givePermissionTo(['offices.view', 'offices.view.details']);
        $service = Service::create(['office_id' => $office->id, 'name' => 'Records',
            'arta_classification' => 'simple', 'priority_level' => 'medium', 'active' => true]);
        foreach (['submitted', 'open', 'in_progress', 'transferred', 'resolved', 'closed', 'cancelled_by_client', 'cancelled_by_office'] as $status) {
            Ticket::create(['id' => (string) Str::ulid(), 'client_id' => $actor->id, 'service_id' => $service->id,
                'office_id' => $other->id, 'origin_office_id' => $other->id, 'current_office_id' => $office->id,
                'title' => 'Request', 'description' => 'Details test', 'status' => $status]);
        }
        Ticket::create(['id' => (string) Str::ulid(), 'client_id' => $actor->id, 'service_id' => $service->id,
            'office_id' => $office->id, 'origin_office_id' => $office->id, 'current_office_id' => $other->id,
            'title' => 'Transferred out', 'description' => 'Details test', 'status' => 'open']);
        $office->schedules()->create(['day_of_week' => 1, 'open_time' => '08:00', 'close_time' => '17:00', 'is_closed' => false]);
        Sanctum::actingAs($actor);
        $this->getJson("/api/offices/{$office->id}/details")->assertOk()
            ->assertJsonPath('data.tickets', ['total' => 8, 'active' => 4, 'completed' => 2, 'cancelled' => 2])
            ->assertJsonPath('data.services_count', 1)->assertJsonPath('data.staff_count', 0)
            ->assertJsonPath('data.schedules', null)->assertJsonPath('data.can_view_schedule', false);
        $actor->givePermissionTo('offices.schedule.view');
        $this->getJson("/api/offices/{$office->id}/details")->assertOk()
            ->assertJsonPath('data.can_view_schedule', true)->assertJsonCount(1, 'data.schedules');
    }

    public function test_permission_registration_preserves_custom_assignments_and_dependencies(): void
    {
        $role = Role::create(['name' => 'custom_observer', 'guard_name' => 'web']);
        $role->givePermissionTo('users.view');
        $migration = require database_path('migrations/2026_10_12_000001_add_detail_permissions.php');
        $migration->up();
        $this->assertSame(['users.view'], $role->fresh()->permissions->pluck('name')->all());
        foreach (['users', 'offices'] as $group) {
            $resolved = app(PermissionDependencyService::class)->resolveDependencies(["$group.view.details"]);
            $this->assertContains("$group.view", $resolved);
        }
    }
}
