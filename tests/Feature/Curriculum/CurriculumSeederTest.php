<?php

use App\Enums\TaskStatus;
use App\Models\Module;
use App\Models\Phase;
use App\Models\Task;
use Database\Seeders\CurriculumSeeder;

function writeCurriculum(string $dir, string $taskTitle = 'Napíš Dockerfile'): void
{
    @mkdir($dir, 0777, true);
    file_put_contents($dir.'/phase-1.yaml', <<<YAML
phase:
  slug: phase-test
  title: Testovacia fáza
  month_from: 0
  month_to: 3
modules:
  - slug: docker
    code: "9"
    title: Docker
    goal: Vedieť Docker.
    milestone: true
    definition_of_done: |
      - image pod 200 MB
    resources:
      - title: Docker docs
        url: https://docs.docker.com
    tasks:
      - slug: docker-multistage
        title: {$taskTitle}
        type: project
        difficulty: 3
        hours: 4.5
YAML);
}

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/kq-curriculum-'.uniqid();
    writeCurriculum($this->dir);
});

it('seeds phases, modules and tasks from yaml', function () {
    (new CurriculumSeeder($this->dir))->run();

    $task = Task::query()->where('slug', 'docker-multistage')->firstOrFail();

    expect(Phase::count())->toBe(1)
        ->and(Module::query()->firstOrFail()->is_milestone)->toBeTrue()
        ->and($task->estimated_hours)->toBe(4.5)
        ->and($task->type->requiresProof())->toBeTrue();
});

it('re-seeds content without losing user progress', function () {
    (new CurriculumSeeder($this->dir))->run();

    Task::query()->where('slug', 'docker-multistage')->update([
        'status' => TaskStatus::Done->value,
        'notes' => 'Moje poznámky',
        'position' => 7,
    ]);

    writeCurriculum($this->dir, 'Napíš multi-stage Dockerfile');
    (new CurriculumSeeder($this->dir))->run();

    $task = Task::query()->where('slug', 'docker-multistage')->firstOrFail();

    expect(Task::count())->toBe(1)
        ->and($task->title)->toBe('Napíš multi-stage Dockerfile')
        ->and($task->status)->toBe(TaskStatus::Done)
        ->and($task->notes)->toBe('Moje poznámky')
        ->and($task->position)->toBe(7);
});

it('fails loudly on malformed yaml', function () {
    file_put_contents($this->dir.'/phase-1.yaml', "phase:\n  title: Bez slugu\nmodules: []\n");

    (new CurriculumSeeder($this->dir))->run();
})->throws(UnexpectedValueException::class);
