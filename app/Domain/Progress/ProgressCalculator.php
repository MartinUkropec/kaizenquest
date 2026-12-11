<?php

namespace App\Domain\Progress;

use App\Enums\TaskStatus;
use App\Models\Task;

final class ProgressCalculator
{
    /**
     * @param  iterable<Task>  $tasks
     */
    public function forTasks(iterable $tasks): Progress
    {
        $doneHours = 0.0;
        $totalHours = 0.0;
        $doneCount = 0;
        $totalCount = 0;

        foreach ($tasks as $task) {
            if ($task->status === TaskStatus::Skipped) {
                continue;
            }

            $totalHours += $task->estimated_hours;
            $totalCount++;

            if ($task->status === TaskStatus::Done) {
                $doneHours += $task->estimated_hours;
                $doneCount++;
            }
        }

        return new Progress($doneHours, $totalHours, $doneCount, $totalCount);
    }
}
