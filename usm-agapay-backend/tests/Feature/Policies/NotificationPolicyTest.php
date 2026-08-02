<?php

namespace Tests\Feature\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_any_is_allowed_for_every_authenticated_role_and_denied_for_guests(): void
    {
        foreach (['system_admin', 'office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertTrue(
                Gate::forUser($user)->allows('viewAny', Notification::class),
                "Role [{$role}] should be allowed to viewAny notifications."
            );
        }

        $this->assertFalse(
            Gate::allows('viewAny', Notification::class),
            'Unauthenticated guests must not viewAny notifications.'
        );
    }

    public function test_view_lets_only_the_owner_see_their_notification(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $other = User::factory()->create(['role' => 'client']);
        $notification = $this->createNotification($owner);

        $this->assertTrue(
            Gate::forUser($owner)->allows('view', $notification),
            'Owner should be allowed to view their own notification.'
        );
        $this->assertFalse(
            Gate::forUser($other)->allows('view', $notification),
            'Other users must not view another user\'s notification.'
        );

        // system_admin bypasses ownership via the Gate::before superuser grant.
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('view', $notification),
            'System admin is exempt from notification ownership.'
        );
    }

    public function test_create_is_always_denied_because_notifications_are_system_generated(): void
    {
        // system_admin bypasses via the Gate::before superuser grant; every
        // other role is denied — notifications are system-generated.
        foreach (['office_admin', 'service_staff', 'client'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertFalse(
                Gate::forUser($user)->allows('create', Notification::class),
                "Role [{$role}] must not create notifications directly."
            );
        }

        $this->assertFalse(
            Gate::allows('create', Notification::class),
            'Unauthenticated guests must not create notifications.'
        );
    }

    public function test_update_lets_only_the_owner_mark_their_notification(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $other = User::factory()->create(['role' => 'client']);
        $notification = $this->createNotification($owner);

        $this->assertTrue(
            Gate::forUser($owner)->allows('update', $notification),
            'Owner should be allowed to update (mark as read) their own notification.'
        );
        $this->assertFalse(
            Gate::forUser($other)->allows('update', $notification),
            'Other users must not update another user\'s notification.'
        );

        // system_admin bypasses ownership via the Gate::before superuser grant.
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('update', $notification),
            'System admin is exempt from notification ownership.'
        );
    }

    public function test_delete_lets_only_the_owner_delete_their_notification(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $other = User::factory()->create(['role' => 'client']);
        $notification = $this->createNotification($owner);

        $this->assertTrue(
            Gate::forUser($owner)->allows('delete', $notification),
            'Owner should be allowed to delete their own notification.'
        );
        $this->assertFalse(
            Gate::forUser($other)->allows('delete', $notification),
            'Other users must not delete another user\'s notification.'
        );

        // system_admin bypasses ownership via the Gate::before superuser grant.
        $systemAdmin = User::factory()->create(['role' => 'system_admin']);
        $this->assertTrue(
            Gate::forUser($systemAdmin)->allows('delete', $notification),
            'System admin is exempt from notification ownership.'
        );
    }

    private function createNotification(User $user): Notification
    {
        return Notification::create([
            'id' => \Illuminate\Support\Str::uuid()->toString(),
            'user_id' => $user->id,
            'type' => 'test',
            'data' => ['message' => 'Hello'],
        ]);
    }
}
