<?php

use App\Jobs\GenerateWeeklyReview;
use App\Models\LlmCall;
use App\Models\Retrospective;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('queues the AI review when a new retrospective is submitted', function () {
    Queue::fake();

    $payload = ['went_well' => 'RAG', 'went_badly' => 'čas', 'next_week' => 'evals', 'energy' => 2];
    $this->put(route('retrospectives.store'), $payload);
    $this->put(route('retrospectives.store'), $payload);

    Queue::assertPushed(GenerateWeeklyReview::class, 1);
});

it('writes the review from activity and the retrospective', function () {
    $this->llm->pushText('**Čo sa podarilo**: RAG.');
    $retro = Retrospective::factory()->create([
        'week_start' => now()->startOfWeek(),
        'went_badly' => 'Málo spánku',
        'energy' => 2,
    ]);

    GenerateWeeklyReview::dispatchSync($retro);

    expect($retro->refresh()->ai_feedback)->toBe('**Čo sa podarilo**: RAG.')
        ->and($retro->ai_feedback_at)->not->toBeNull();

    $prompt = $this->llm->sent[0]['request']->messages[0]['content'];
    expect($prompt)->toContain('Málo spánku')->toContain('Energia: 2/5')->toContain('Kapacita');
});

it('keeps the retrospective untouched when the AI is unavailable', function () {
    LlmCall::query()->create(['feature' => 'x', 'model' => 'x', 'status' => 'ok', 'cost_usd' => 1000]);
    $retro = Retrospective::factory()->create(['week_start' => now()->startOfWeek()]);

    GenerateWeeklyReview::dispatchSync($retro);

    expect($retro->refresh()->ai_feedback)->toBeNull();
});

it('queues a missing review from the scheduler command', function () {
    Queue::fake();
    Retrospective::factory()->create(['week_start' => now()->startOfWeek()]);

    $this->artisan('kaizen:weekly-review')->assertSuccessful();

    Queue::assertPushed(GenerateWeeklyReview::class);
});

it('shows monthly usage per feature', function () {
    LlmCall::query()->create(['feature' => 'tutor', 'model' => 'claude-opus-5-5', 'status' => 'ok', 'input_tokens' => 100, 'output_tokens' => 50, 'cost_usd' => 0.25]);
    LlmCall::query()->create(['feature' => 'tutor', 'model' => 'claude-opus-5-5', 'status' => 'error', 'cost_usd' => 0]);

    $this->get(route('ai-usage'))->assertInertia(fn (Assert $page) => $page
        ->component('ai/Usage')
        ->where('spent', 0.25)
        ->where('by_feature.0.calls', 2)
        ->where('by_feature.0.failed', 1)
        ->has('daily', 30));
});
