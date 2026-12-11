<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->subHours(2);

        return [
            'task_id' => Task::factory(),
            'started_at' => $start,
            'ended_at' => $start->copy()->addMinutes(60),
            'minutes' => 60,
        ];
    }
}
