<?php

use App\Models\EarnedBadge;
use App\Models\Module;
use App\Models\Retrospective;
use App\Models\Task;
use App\Models\User;
use App\Models\XpEvent;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('awards XP and the first badge when a task is completed', function () {
    $task = Task::factory()->create(['title' => 'RAG', 'type' => 'practice', 'difficulty' => 2]);

    $this->put(route('tasks.status', $task), ['status' => 'done'])
        ->assertInertiaFlash('celebrations', [
            ['title' => '+60 XP', 'description' => 'Úloha: RAG'],
            ['title' => 'Odznak: Prvý krok', 'description' => 'Dokončená prvá úloha.'],
        ]);

    expect((int) XpEvent::sum('amount'))->toBe(60)
        ->and(EarnedBadge::where('badge_key', 'first-step')->exists())->toBeTrue();
});

it('revokes XP on reopen and does not double count on re-completion', function () {
    $task = Task::factory()->create(['type' => 'learn', 'difficulty' => 1]);

    $this->put(route('tasks.status', $task), ['status' => 'done']);
    $this->put(route('tasks.status', $task), ['status' => 'in_progress']);
    expect((int) XpEvent::sum('amount'))->toBe(0);

    $this->put(route('tasks.status', $task), ['status' => 'done']);
    expect((int) XpEvent::sum('amount'))->toBe(20);
});

it('announces a level up', function () {
    XpEvent::create(['amount' => 590, 'reason' => 'seed', 'occurred_at' => now()]);
    $task = Task::factory()->create(['title' => 'Tokeny', 'type' => 'learn', 'difficulty' => 1]);

    $this->put(route('tasks.status', $task), ['status' => 'done'])
        ->assertInertiaFlash('celebrations', [
            ['title' => '+20 XP', 'description' => 'Úloha: Tokeny'],
            ['title' => 'Level 2: AI-augmented dev', 'description' => 'Nový kariérny krok. Len tak ďalej.'],
            ['title' => 'Odznak: Prvý krok', 'description' => 'Dokončená prvá úloha.'],
        ]);
});

it('marks a module badge once all its tasks are done', function () {
    $module = Module::factory()->create(['slug' => 'portfolio-invoice-pipeline']);
    $task = Task::factory()->for($module)->create(['type' => 'project', 'proof_url' => 'https://github.com/x/y']);

    $this->put(route('tasks.status', $task), ['status' => 'done']);

    expect(EarnedBadge::where('badge_key', 'first-llm-project')->exists())->toBeTrue();
});

it('lets the user claim manual badges only', function () {
    $this->post(route('achievements.claim', 'first-ai-client'))->assertRedirect();
    $this->post(route('achievements.claim', 'aws-certified'))->assertForbidden();

    expect(EarnedBadge::pluck('badge_key')->all())->toBe(['first-ai-client']);
});

it('shows the achievements page with level and badges', function () {
    $this->get(route('achievements.index'))
        ->assertInertia(fn ($page) => $page
            ->component('achievements/Index')
            ->where('level.title', 'Medior Laravel dev')
            ->has('badges', 15));
});

it('stores a weekly retrospective once and awards XP once', function () {
    $payload = ['went_well' => 'RAG', 'went_badly' => 'Málo spánku', 'next_week' => 'Evals', 'energy' => 4];

    $this->put(route('retrospectives.store'), $payload)->assertSessionHasNoErrors();
    $this->put(route('retrospectives.store'), [...$payload, 'went_well' => 'RAG + evals']);

    expect(Retrospective::count())->toBe(1)
        ->and(Retrospective::first()->went_well)->toBe('RAG + evals')
        ->and((int) XpEvent::sum('amount'))->toBe(30);
});

it('reminds about the retrospective from Friday until it is written', function () {
    $this->travelTo('2026-01-15 12:00'); // Thursday
    $this->get(route('roadmap'))->assertInertia(fn ($page) => $page->where('retroDue', false));

    $this->travelTo('2026-01-16 12:00'); // Friday
    $this->get(route('roadmap'))->assertInertia(fn ($page) => $page->where('retroDue', true));

    Retrospective::factory()->create(['week_start' => '2026-01-12']);
    $this->get(route('roadmap'))->assertInertia(fn ($page) => $page->where('retroDue', false));
});
