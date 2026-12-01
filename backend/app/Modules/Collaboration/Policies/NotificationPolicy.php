<?php

namespace App\Modules\Collaboration\Policies;

use App\Models\User;
use App\Modules\Collaboration\Models\Notification;

class NotificationPolicy
{
    public function view(User $user, Notification $notification): bool
    {
        return $notification->user_id === $user->id;
    }

    public function update(User $user, Notification $notification): bool
    {
        return $notification->user_id === $user->id;
    }
}
