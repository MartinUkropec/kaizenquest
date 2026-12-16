<?php

use App\Enums\TaskStatus;
use App\Events\TaskCompleted;
use App\Models\Module;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('shows a task with rendered markdown notes', function () {
    $task = Task::factory()->create(['notes' => '**tučné** <script>alert(1)</script>']);

    $this->get(route('tasks.show', $task))
        ->assertInertia(fn ($page) => $page
            ->component('tasks/Show')
            ->where('task.notes_html', fn ($html) => str_contains($html, '<strong>tučné</strong>') && ! str_contains($html, '<script>')));
});

it('completes a practice task and dispatches an event', function () {
    Event::fake([TaskCompleted::class]);
    $task = Task::factory()->create();

    $this->put(route('tasks.status', $task), ['status' => 'done'])->assertRedirect();

    expect($task->fresh()->status)->toBe(TaskStatus::Done)
        ->and($task->fresh()->completed_at)->not->toBeNull();
    Event::assertDispatched(TaskCompleted::class);
});

it('refuses to complete a project task without proof', function () {
    $task = Task::factory()->project()->create();

    $this->put(route('tasks.status', $task), ['status' => 'done'])->assertSessionHasErrors('status');
    expect($task->fresh()->status)->toBe(TaskStatus::NotStarted);

    $task->update(['proof_url' => 'https://github.com/example/repo']);
    $this->put(route('tasks.status', $task), ['status' => 'done'])->assertSessionHasNoErrors();
    expect($task->fresh()->status)->toBe(TaskStatus::Done);
});

it('requires a reason to skip a task', function () {
    $task = Task::factory()->create();

    $this->put(route('tasks.status', $task), ['status' => 'skipped'])->assertSessionHasErrors('skip_reason');
    $this->put(route('tasks.status', $task), ['status' => 'skipped', 'skip_reason' => 'Už to viem z práce']);

    expect($task->fresh()->status)->toBe(TaskStatus::Skipped)
        ->and($task->fresh()->skip_reason)->toBe('Už to viem z práce');
});

it('clears completion when a task is reopened', function () {
    $task = Task::factory()->status(TaskStatus::Done)->create();

    $this->put(route('tasks.status', $task), ['status' => 'in_progress']);

    expect($task->fresh()->completed_at)->toBeNull();
});

it('logs time manually and starts the task', function () {
    $task = Task::factory()->create();

    $this->post(route('time-entries.store', $task), ['date' => now()->toDateString(), 'minutes' => 45])
        ->assertSessionHasNoErrors();

    expect((int) $task->timeEntries()->sum('minutes'))->toBe(45)
        ->and($task->fresh()->status)->toBe(TaskStatus::InProgress);
});

it('rejects time entries in the future', function () {
    $task = Task::factory()->create();

    $this->post(route('time-entries.store', $task), ['date' => now()->addDay()->toDateString(), 'minutes' => 30])
        ->assertSessionHasErrors('date');
});

it('runs a single start/stop timer at a time', function () {
    [$a, $b] = Task::factory()->count(2)->create();

    $this->travelTo(now()->setTime(10, 0));
    $this->post(route('timer.start', $a));

    $this->travel(25)->minutes();
    $this->post(route('timer.start', $b));

    $this->travel(10)->minutes();
    $this->delete(route('timer.stop'));

    expect(TimeEntry::query()->running()->count())->toBe(0)
        ->and((int) $a->timeEntries()->sum('minutes'))->toBe(25)
        ->and((int) $b->timeEntries()->sum('minutes'))->toBe(10);
});

it('shares the running timer with every page', function () {
    $task = Task::factory()->create(['title' => 'Docker']);
    $this->post(route('timer.start', $task));

    $this->get(route('roadmap'))
        ->assertInertia(fn ($page) => $page->where('timer.task_title', 'Docker'));
});

it('creates, reorders and deletes custom tasks', function () {
    $module = Module::factory()->create();
    $existing = Task::factory()->for($module)->create(['position' => 1]);

    $this->post(route('tasks.store', $module), [
        'title' => 'Vlastná úloha',
        'type' => 'practice',
        'difficulty' => 1,
        'estimated_hours' => 1.5,
    ])->assertRedirect();

    $custom = Task::query()->where('title', 'Vlastná úloha')->firstOrFail();
    expect($custom->is_custom)->toBeTrue()->and($custom->position)->toBe(2);

    $this->put(route('tasks.reorder', $module), ['ids' => [$custom->id, $existing->id]]);
    expect($custom->fresh()->position)->toBe(1)->and($existing->fresh()->position)->toBe(2);

    $this->delete(route('tasks.destroy', $custom))->assertRedirect(route('modules.show', $module));
    $this->delete(route('tasks.destroy', $existing))->assertForbidden();
});

it('renders the roadmap and module pages', function () {
    $task = Task::factory()->create();

    $this->get(route('roadmap'))->assertInertia(fn ($page) => $page->component('roadmap/Index')->has('phases', 1));
    $this->get(route('modules.show', $task->module))
        ->assertInertia(fn ($page) => $page->component('modules/Show')->has('module.tasks', 1));
});
