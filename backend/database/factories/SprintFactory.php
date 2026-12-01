<?php

namespace Database\Factories;

use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Models\Sprint;
use App\Modules\Sprints\SprintStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sprint>
 */
class SprintFactory extends Factory
{
    protected $model = Sprint::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => fake()->unique()->words(2, true),
            'status' => SprintStatus::Planned->value,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addWeeks(2)->toDateString(),
        ];
    }
}
