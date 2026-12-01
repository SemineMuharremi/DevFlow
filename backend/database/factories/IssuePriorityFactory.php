<?php

namespace Database\Factories;

use App\Modules\Issues\Models\IssuePriority;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IssuePriority>
 */
class IssuePriorityFactory extends Factory
{
    protected $model = IssuePriority::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->unique()->word(),
            'level' => fake()->numberBetween(1, 4),
        ];
    }
}
