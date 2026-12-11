<?php

namespace App\Actions\Tasks;

use App\Enums\TaskStatus;
use App\Events\TimeLogged;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Support\Facades\DB;

/**
 * Start/stop timer. Only one timer can run at a time; starting a new one stops the previous.
 */
final class Timer
{
    public function __construct(private readonly ChangeTaskStatus $changeStatus) {}

    public function running(): ?TimeEntry
    {
        return TimeEntry::query()->running()->with('task:id,title,module_id')->latest('started_at')->first();
    }

    public function start(Task $task): TimeEntry
    {
        return DB::transaction(function () use ($task) {
            $this->stop();

            if ($task->status === TaskStatus::NotStarted) {
                $this->changeStatus->handle($task, TaskStatus::InProgress);
            }

            return $task->timeEntries()->create(['started_at' => now()]);
        });
    }

    public function stop(): ?TimeEntry
    {
        $entry = $this->running();

        if ($entry === null) {
            return null;
        }

        $endedAt = now();
        $entry->update([
            'ended_at' => $endedAt,
            'minutes' => max(1, (int) round($entry->started_at->diffInSeconds($endedAt) / 60)),
        ]);

        TimeLogged::dispatch($entry);

        return $entry;
    }
}
