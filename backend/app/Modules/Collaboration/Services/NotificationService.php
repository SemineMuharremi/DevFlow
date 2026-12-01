<?php

namespace App\Modules\Collaboration\Services;

use App\Models\User;
use App\Modules\Collaboration\Models\Notification;

class NotificationService
{
    public function notify(User $recipient, int $organizationId, string $type, array $data): Notification
    {
        return Notification::create([
            'organization_id' => $organizationId,
            'user_id' => $recipient->id,
            'type' => $type,
            'data' => $data,
            'created_at' => now(),
        ]);
    }
}
