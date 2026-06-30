<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_any_is_allowed_only_for_system_admin(): void
    {
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('viewAny', User::class),
            'System admin should be allowed to viewAny users.'
        );

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('viewAny', User::class),
                "Role [{$role}] must not viewAny users."
            );
        }

        $this->assertFalse(
            Gate::allows('viewAny', User::class),
            'Unauthenticated guests must not viewAny users.'
        );
    }

    public function test_view_is_allowed_only_for_system_admin(): void
    {
        $target = User::factory()->create(['role' => 'client']);

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('view', $target),
            'System admin should be allowed to view any user.'
        );

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('view', $target),
                "Role [{$role}] must not view other users."
            );
        }
    }

    public function test_create_is_allowed_only_for_system_admin(): void
    {
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('create', User::class),
            'System admin should be allowed to create users.'
        );

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('create', User::class),
                "Role [{$role}] must not create users."
            );
        }
    }

    public function test_update_is_allowed_only_for_system_admin(): void
    {
        $target = User::factory()->create(['role' => 'client']);

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('update', $target),
            'System admin should be allowed to update any user.'
        );

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('update', $target),
                "Role [{$role}] must not update other users."
            );
        }
    }

    public function test_delete_is_allowed_only_for_system_admin(): void
    {
        $target = User::factory()->create(['role' => 'client']);

        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('delete', $target),
            'System admin should be allowed to delete any user.'
        );

        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('delete', $target),
                "Role [{$role}] must not delete other users."
            );
        }
    }
}
