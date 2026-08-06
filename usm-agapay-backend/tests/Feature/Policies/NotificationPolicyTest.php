<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Notification policy surface:
 *   viewAny, view, create, update, delete.
 *
 * viewAny is open to any authenticated user. view/update/delete are pure
 * ownership checks and never depend on permissions. The system admin
 * passes every ability through the AppServiceProvider Gate::before
 * override, so they are exempt from notification ownership.
 */
class NotificationPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_view_any_is_allowed_for_every_authenticated_user(): void
    {
        foreach (['system_admin', 'office_admin', 'service_staff', 'client'] as $role) {
            $this->assertTrue(
                Gate::forUser($this->user($role))->allows('viewAny', Notification::class),
                "Role [{$role}] should be allowed to viewAny notifications."
            );
        }
    }

    public function test_view_lets_only_the_owner_see_their_notification(): void
    {
        $owner = $this->user('client');
        $other = $this->user('client');
        $notification = $this->createNotification($owner);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $notification));
        $this->assertFalse(Gate::forUser($other)->allows('view', $notification));
        // System admin passes ownership checks via the global grant.
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('view', $notification));
    }

    public function test_create_is_denied_for_everyone_except_the_system_admin_override(): void
    {
        $this->assertFalse(Gate::forUser($this->user('office_admin'))->allows('create', Notification::class));
        $this->assertFalse(Gate::forUser($this->user('service_staff'))->allows('create', Notification::class));
        $this->assertFalse(Gate::forUser($this->user('client'))->allows('create', Notification::class));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('create', Notification::class));
    }

    public function test_update_and_delete_let_only_the_owner(): void
    {
        $owner = $this->user('client');
        $other = $this->user('client');
        $notification = $this->createNotification($owner);

        $this->assertTrue(Gate::forUser($owner)->allows('update', $notification));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $notification));
        $this->assertFalse(Gate::forUser($other)->allows('update', $notification));
        $this->assertFalse(Gate::forUser($other)->allows('delete', $notification));
        $this->assertTrue(Gate::forUser($this->user('system_admin'))->allows('delete', $notification));
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function createNotification(User $user): Notification
    {
        return Notification::create([
            'id' => Str::uuid()->toString(),
            'user_id' => $user->id,
            'type' => 'test',
            'data' => ['message' => 'Hello'],
        ]);
    }
}
