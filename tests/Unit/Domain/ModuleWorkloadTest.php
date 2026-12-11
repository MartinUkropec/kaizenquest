<?php

use App\Domain\Planning\ModuleWorkload;
use App\Enums\TaskStatus;
use App\Models\Module;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

function moduleWith(int $knownPercent, array $tasks): Module
{
    $module = new Module(['known_percent' => $knownPercent]);
    $module->setRelation('tasks', new Collection($tasks));

    return $module;
}

function workloadTask(float $hours, TaskStatus $status, int $loggedMinutes = 0): Task
{
    $task = new Task(['estimated_hours' => $hours, 'status' => $status]);
    $task->setAttribute('logged_minutes', $loggedMinutes);

    return $task;
}

it('reduces planned hours by what the user already knows', function () {
    $module = moduleWith(50, [
        workloadTask(4, TaskStatus::NotStarted),
        workloadTask(4, TaskStatus::Done),
        workloadTask(10, TaskStatus::Skipped),
    ]);

    expect((new ModuleWorkload)->plannedHours($module))->toBe(4.0);
});

it('subtracts logged time from open tasks for remaining hours', function () {
    $module = moduleWith(0, [
        workloadTask(4, TaskStatus::InProgress, 90),
        workloadTask(2, TaskStatus::Done, 120),
        workloadTask(1, TaskStatus::NotStarted, 120),
    ]);

    expect((new ModuleWorkload)->remainingHours($module))->toBe(2.5);
});
