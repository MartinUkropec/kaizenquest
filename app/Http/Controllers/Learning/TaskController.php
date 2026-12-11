<?php

namespace App\Http\Controllers\Learning;

use App\Actions\Tasks\ChangeTaskStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\CurriculumPresenter;
use App\Http\Requests\Tasks\ChangeStatusRequest;
use App\Http\Requests\Tasks\TaskRequest;
use App\Models\Module;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function show(Task $task, CurriculumPresenter $presenter): Response
    {
        $task->load(['module', 'timeEntries'])->loadSum('timeEntries as logged_minutes', 'minutes');

        return Inertia::render('tasks/Show', [
            'task' => $presenter->task($task),
            'statuses' => collect(TaskStatus::cases())
                ->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
        ]);
    }

    public function store(TaskRequest $request, Module $module): RedirectResponse
    {
        $task = $module->tasks()->create([
            ...$request->validated(),
            'position' => (int) $module->tasks()->max('position') + 1,
            'is_custom' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Úloha pridaná.']);

        return to_route('tasks.show', $task);
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Uložené.']);

        return back();
    }

    public function status(ChangeStatusRequest $request, Task $task, ChangeTaskStatus $action): RedirectResponse
    {
        $action->handle($task, $request->status(), $request->string('skip_reason')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Stav: '.$task->status->label().'.']);

        return back();
    }

    public function destroy(Task $task): RedirectResponse
    {
        abort_unless($task->is_custom, 403, 'Úlohy z učebného plánu sa nemažú, môžeš ich preskočiť.');

        $module = $task->module;
        $task->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Úloha zmazaná.']);

        return to_route('modules.show', $module);
    }

    /**
     * Persist a new task order within one module.
     */
    public function reorder(Request $request, Module $module): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ])['ids'];

        DB::transaction(function () use ($module, $ids) {
            foreach (array_values($ids) as $index => $id) {
                $module->tasks()->whereKey($id)->update(['position' => $index + 1]);
            }
        });

        return back();
    }
}
