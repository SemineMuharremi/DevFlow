<?php

namespace Database\Factories;

use App\Modules\Collaboration\Models\Comment;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    protected $model = Comment::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'commentable_type' => 'issue',
            'body' => fake()->sentence(),
        ];
    }
}
