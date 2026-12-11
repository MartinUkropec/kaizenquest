<?php

use App\Domain\Progress\ProgressCalculator;
use App\Enums\TaskStatus;
use App\Models\Task;

function task(float $hours, TaskStatus $status): Task
{
    return new Task(['estimated_hours' => $hours, 'status' => $status]);
}

it('weights progress by estimated hours', function () {
    $progress = (new ProgressCalculator)->forTasks([
        task(6, TaskStatus::Done),
        task(2, TaskStatus::InProgress),
        task(2, TaskStatus::NotStarted),
    ]);

    expect($progress->percent())->toBe(60)
        ->and($progress->doneCount)->toBe(1)
        ->and($progress->totalCount)->toBe(3);
});

it('excludes skipped tasks from the total', function () {
    $progress = (new ProgressCalculator)->forTasks([
        task(5, TaskStatus::Done),
        task(5, TaskStatus::Skipped),
    ]);

    expect($progress->percent())->toBe(100)
        ->and($progress->totalHours)->toBe(5.0);
});

it('returns zero for an empty set', function () {
    expect((new ProgressCalculator)->forTasks([])->percent())->toBe(0);
});
