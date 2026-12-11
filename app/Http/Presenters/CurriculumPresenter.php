<?php

namespace App\Http\Presenters;

use App\Domain\Planning\ModuleWorkload;
use App\Domain\Progress\ProgressCalculator;
use App\Models\Module;
use App\Models\Phase;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Support\Str;

/**
 * Shapes Eloquent models into the props the Vue pages consume.
 */
final class CurriculumPresenter
{
    public function __construct(
        private readonly ProgressCalculator $progress,
        private readonly ModuleWorkload $workload,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function phase(Phase $phase): array
    {
        $tasks = $phase->modules->flatMap(fn (Module $m) => $m->tasks);

        return [
            'id' => $phase->id,
            'slug' => $phase->slug,
            'title' => $phase->title,
            'description' => $phase->description,
            'month_from' => $phase->month_from,
            'month_to' => $phase->month_to,
            'progress' => $this->progress->forTasks($tasks)->toArray(),
            'planned_end_on' => $phase->modules->max(fn (Module $m) => $m->planned_end_on?->toDateString()),
            'modules' => $phase->modules->map(fn (Module $m) => $this->moduleSummary($m))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function moduleSummary(Module $module): array
    {
        return [
            'id' => $module->id,
            'slug' => $module->slug,
            'code' => $module->code,
            'title' => $module->title,
            'goal' => $module->goal,
            'is_milestone' => $module->is_milestone,
            'is_custom' => $module->is_custom,
            'known_percent' => $module->known_percent,
            'planned_hours' => $this->workload->plannedHours($module),
            'logged_hours' => round($module->tasks->sum(fn (Task $t) => $t->loggedHours()), 1),
            'planned_start_on' => $module->planned_start_on?->toDateString(),
            'planned_end_on' => $module->planned_end_on?->toDateString(),
            'progress' => $this->progress->forTasks($module->tasks)->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function module(Module $module): array
    {
        return [
            ...$this->moduleSummary($module),
            'phase' => ['id' => $module->phase->id, 'title' => $module->phase->title],
            'definition_of_done' => $module->definition_of_done,
            'definition_of_done_html' => $this->markdown($module->definition_of_done),
            'resources' => $module->resources ?? [],
            'tasks' => $module->tasks->map(fn (Task $t) => $this->taskSummary($t))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function taskSummary(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'type' => $task->type->value,
            'type_label' => $task->type->label(),
            'difficulty' => $task->difficulty,
            'status' => $task->status->value,
            'status_label' => $task->status->label(),
            'estimated_hours' => $task->estimated_hours,
            'logged_hours' => $task->loggedHours(),
            'has_proof' => filled($task->proof_url),
            'is_custom' => $task->is_custom,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function task(Task $task): array
    {
        return [
            ...$this->taskSummary($task),
            'description' => $task->description,
            'description_html' => $this->markdown($task->description),
            'notes' => $task->notes,
            'notes_html' => $this->markdown($task->notes),
            'proof_url' => $task->proof_url,
            'skip_reason' => $task->skip_reason,
            'requires_proof' => $task->type->requiresProof(),
            'started_at' => $task->started_at?->toIso8601String(),
            'completed_at' => $task->completed_at?->toIso8601String(),
            'module' => [
                'slug' => $task->module->slug,
                'code' => $task->module->code,
                'title' => $task->module->title,
            ],
            'time_entries' => $task->timeEntries->map(fn (TimeEntry $e) => [
                'id' => $e->id,
                'started_at' => $e->started_at->toIso8601String(),
                'ended_at' => $e->ended_at?->toIso8601String(),
                'minutes' => $e->minutes,
                'note' => $e->note,
            ])->values()->all(),
        ];
    }

    /**
     * Markdown is rendered server-side with raw HTML stripped and unsafe links disabled.
     */
    public function markdown(?string $text): ?string
    {
        if (blank($text)) {
            return null;
        }

        return Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
