<?php

namespace Database\Factories;

use App\Models\Module;
use App\Models\Phase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'phase_id' => Phase::factory(),
            'slug' => fake()->unique()->slug(3),
            'title' => fake()->words(3, true),
            'goal' => fake()->sentence(),
            'definition_of_done' => '- '.fake()->sentence(),
            'resources' => [],
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
