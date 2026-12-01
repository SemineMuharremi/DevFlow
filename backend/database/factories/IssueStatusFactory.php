<?php

namespace Database\Factories;

use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Issues\StatusCategory;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IssueStatus>
 */
class IssueStatusFactory extends Factory
{
    protected $model = IssueStatus::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->unique()->word(),
            'category' => StatusCategory::Todo->value,
            'position' => 0,
        ];
    }
}
