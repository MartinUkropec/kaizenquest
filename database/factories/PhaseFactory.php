<?php

namespace Database\Factories;

use App\Models\Phase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Phase>
 */
class PhaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(3),
            'title' => fake()->words(2, true),
            'month_from' => 0,
            'month_to' => 3,
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
