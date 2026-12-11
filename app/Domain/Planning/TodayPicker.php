<?php

namespace App\Domain\Planning;

use App\Enums\TaskStatus;
use App\Models\Task;

/**
 * Picks the 1-3 next tasks to work on today: started work first, then curriculum order,
 * until the remaining estimate fills one study day.
 */
final class TodayPicker
{
    public const int MAX_TASKS = 3;

    /**
     * @param  iterable<Task>  $orderedTasks  tasks in curriculum order
     * @return list<Task>
     */
    public function pick(iterable $orderedTasks, float $dailyHours): array
    {
        $inProgress = [];
        $notStarted = [];

        foreach ($orderedTasks as $task) {
            match ($task->status) {
                TaskStatus::InProgress => $inProgress[] = $task,
                TaskStatus::NotStarted => $notStarted[] = $task,
                default => null,
            };
        }

        $picked = [];
        $hours = 0.0;

        foreach ([...$inProgress, ...$notStarted] as $task) {
            if (count($picked) >= self::MAX_TASKS || ($picked !== [] && $hours >= $dailyHours)) {
                break;
            }

            $picked[] = $task;
            $hours += max(0.25, $task->estimated_hours - $task->loggedHours());
        }

        return $picked;
    }
}
