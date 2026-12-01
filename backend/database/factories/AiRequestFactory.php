<?php

namespace Database\Factories;

use App\Modules\Ai\Models\AiRequest;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRequest>
 */
class AiRequestFactory extends Factory
{
    protected $model = AiRequest::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'feature' => 'generate_description',
            'provider' => 'null',
            'input_context' => ['title' => fake()->sentence()],
            'status' => 'succeeded',
            'created_at' => now(),
        ];
    }
}
