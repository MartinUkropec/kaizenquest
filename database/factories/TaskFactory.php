<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Module;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'title' => fake()->sentence(4),
            'type' => TaskType::Practice,
            'difficulty' => 2,
            'estimated_hours' => 2,
            'status' => TaskStatus::NotStarted,
            'position' => fake()->numberBetween(1, 50),
        ];
    }

    public function project(): static
    {
        return $this->state(['type' => TaskType::Project]);
    }

    public function status(TaskStatus $status): static
    {
        return $this->state([
            'status' => $status,
            'completed_at' => $status === TaskStatus::Done ? now() : null,
        ]);
    }
}
