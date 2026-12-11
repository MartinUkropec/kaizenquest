<?php

namespace Database\Factories;

use App\Models\Retrospective;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Retrospective>
 */
class RetrospectiveFactory extends Factory
{
    public function definition(): array
    {
        return [
            'week_start' => now()->startOfWeek()->toDateString(),
            'went_well' => fake()->sentence(),
            'went_badly' => fake()->sentence(),
            'next_week' => fake()->sentence(),
            'energy' => 3,
        ];
    }
}
