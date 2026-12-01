<?php

namespace Database\Factories;

use App\Modules\Collaboration\Models\Notification;
use App\Modules\Organizations\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'user_id' => User::factory(),
            'type' => 'comment.mentioned',
            'data' => ['issue_id' => 1],
            'created_at' => now(),
        ];
    }
}
