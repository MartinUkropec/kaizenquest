<?php

namespace App\Listeners;

use App\Actions\Gamification\Gamification;
use App\Domain\Gamification\XpRules;
use App\Events\TaskCompleted;
use App\Events\TaskReopened;

/**
 * Credits XP when a task is completed and reverses it when the task is reopened.
 * Using the net ledger value makes repeated toggling idempotent.
 */
final class AwardTaskXp
{
    public function __construct(
        private readonly Gamification $gamification,
        private readonly XpRules $rules,
    ) {}

    public function handle(TaskCompleted|TaskReopened $event): void
    {
        $task = $event->task;
        $credited = $this->gamification->netFor($task);

        if ($event instanceof TaskCompleted) {
            $target = $this->rules->forTask($task->type, $task->difficulty);
            $this->gamification->award($target - $credited, "Úloha: {$task->title}", $task);

            return;
        }

        $this->gamification->award(-$credited, "Znovu otvorené: {$task->title}", $task);
    }
}
