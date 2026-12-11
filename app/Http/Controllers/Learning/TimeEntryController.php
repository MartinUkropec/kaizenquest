<?php

namespace App\Http\Controllers\Learning;

use App\Actions\Tasks\ChangeTaskStatus;
use App\Actions\Tasks\Timer;
use App\Enums\TaskStatus;
use App\Events\TimeLogged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\StoreTimeEntryRequest;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;

class TimeEntryController extends Controller
{
    public function store(StoreTimeEntryRequest $request, Task $task, ChangeTaskStatus $changeStatus): RedirectResponse
    {
        $minutes = $request->integer('minutes');
        // Manual entries are anchored at 09:00 so they land on the chosen calendar day.
        $startedAt = Date::parse($request->string('date')->toString())->setTime(9, 0);

        $entry = $task->timeEntries()->create([
            'started_at' => $startedAt,
            'ended_at' => $startedAt->copy()->addMinutes($minutes),
            'minutes' => $minutes,
            'note' => $request->input('note'),
        ]);

        if ($task->status === TaskStatus::NotStarted) {
            $changeStatus->handle($task, TaskStatus::InProgress);
        }

        TimeLogged::dispatch($entry);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Zapísaných {$minutes} min."]);

        return back();
    }

    public function destroy(TimeEntry $timeEntry): RedirectResponse
    {
        $timeEntry->delete();

        return back();
    }

    public function start(Task $task, Timer $timer): RedirectResponse
    {
        $timer->start($task);

        return back();
    }

    public function stop(Timer $timer): RedirectResponse
    {
        $entry = $timer->stop();

        if ($entry !== null) {
            Inertia::flash('toast', ['type' => 'success', 'message' => "Timer zastavený: {$entry->minutes} min."]);
        }

        return back();
    }
}
