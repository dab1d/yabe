<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

class NotificationPolicy
{
    public function markAsRead(User $authenticatedUser, Notification $notification): bool
    {
        return $authenticatedUser->id === $notification->id_user;
    }
}
