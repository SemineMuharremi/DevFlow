<?php

namespace Database\Factories;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Projects\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->unique()->catchPhrase(),
            'key' => strtoupper(fake()->unique()->lexify('???')),
            'is_restricted' => false,
        ];
    }
}
