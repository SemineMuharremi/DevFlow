<?php

namespace Database\Factories;

use App\Modules\Issues\IssueType;
use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssuePriority;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Projects\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory
{
    protected $model = Issue::class;

    public function definition(): array
    {
        $project = Project::factory()->create();
        $status = IssueStatus::factory()->create(['organization_id' => $project->organization_id]);

        return [
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'number' => fake()->unique()->numberBetween(1, 100000),
            'title' => fake()->sentence(4),
            'type' => IssueType::Task->value,
            'status_id' => $status->id,
            'reporter_id' => null,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(function () use ($project) {
            $status = IssueStatus::factory()->create(['organization_id' => $project->organization_id]);

            return [
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'status_id' => $status->id,
            ];
        });
    }

    public function withPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority_id' => IssuePriority::factory()->create(['organization_id' => $attributes['organization_id']])->id,
        ]);
    }
}
