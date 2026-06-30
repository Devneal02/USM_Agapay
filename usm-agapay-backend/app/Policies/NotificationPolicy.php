<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;

class NotificationPolicy
{
    /**
     * Determine whether the user can view any notifications.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the notification.
     */
    public function view(User $user, Notification $notification): bool
    {
        return $notification->user_id === $user->id;
    }

    /**
     * Determine whether the user can create a notification.
     * Notifications are system-generated; no user should create them directly.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the notification (mark as read).
     */
    public function update(User $user, Notification $notification): bool
    {
        return $notification->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the notification.
     */
    public function delete(User $user, Notification $notification): bool
    {
        return $notification->user_id === $user->id;
    }
}