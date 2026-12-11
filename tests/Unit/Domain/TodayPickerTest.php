<?php

use App\Domain\Planning\TodayPicker;
use App\Enums\TaskStatus;
use App\Models\Task;

function pickTask(string $title, float $hours, TaskStatus $status = TaskStatus::NotStarted, int $loggedMinutes = 0): Task
{
    $task = new Task(['title' => $title, 'estimated_hours' => $hours, 'status' => $status]);
    $task->setAttribute('logged_minutes', $loggedMinutes);

    return $task;
}

it('prefers tasks already in progress', function () {
    $picked = (new TodayPicker)->pick([
        pickTask('first', 1),
        pickTask('started', 1, TaskStatus::InProgress),
    ], 2);

    expect(array_map(fn ($t) => $t->title, $picked))->toBe(['started', 'first']);
});

it('stops once the daily capacity is filled', function () {
    $picked = (new TodayPicker)->pick([
        pickTask('big', 3),
        pickTask('next', 1),
    ], 2);

    expect($picked)->toHaveCount(1);
});

it('accounts for already logged time and caps at three tasks', function () {
    $picked = (new TodayPicker)->pick([
        pickTask('almost done', 2, TaskStatus::InProgress, 105),
        pickTask('b', 0.5),
        pickTask('c', 0.5),
        pickTask('d', 0.5),
    ], 5);

    expect(array_map(fn ($t) => $t->title, $picked))->toBe(['almost done', 'b', 'c']);
});

it('ignores closed tasks', function () {
    $picked = (new TodayPicker)->pick([
        pickTask('done', 1, TaskStatus::Done),
        pickTask('skipped', 1, TaskStatus::Skipped),
    ], 2);

    expect($picked)->toBe([]);
});
