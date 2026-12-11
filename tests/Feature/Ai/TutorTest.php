<?php

use App\Domain\Llm\LlmException;
use App\Http\Controllers\Ai\TutorController;
use App\Models\Module;
use App\Models\Task;
use App\Models\TutorMessage;
use App\Models\User;
use App\Services\Ai\Tutor;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->module = Module::factory()->create(['title' => 'RAG základy']);
    Task::factory()->for($this->module)->create(['notes' => 'Embeddingy sú vektory významu.']);
});

it('streams the answer and stores the conversation', function () {
    $this->llm->pushText('Čo si myslíš, prečo vektory?');

    $response = $this->post(route('tutor.ask', $this->module), ['message' => 'Čo je embedding?']);

    expect($response->streamedContent())->toBe('Čo si myslíš, prečo vektory?')
        ->and(TutorMessage::query()->pluck('role')->all())->toBe(['user', 'assistant']);

    $request = $this->llm->sent[0]['request'];
    expect($request->feature)->toBe('tutor')
        ->and($request->system)->toContain('RAG základy')
        ->and($request->system)->toContain('Embeddingy sú vektory významu.')
        ->and($request->messages)->toBe([['role' => 'user', 'content' => 'Čo je embedding?']]);
});

it('reports a failure inside the stream instead of a 500', function () {
    $this->llm->push(new LlmException('Mesačný rozpočet na AI je vyčerpaný.'));
    config(['llm.fallback_model' => config('llm.model')]);

    $content = $this->post(route('tutor.ask', $this->module), ['message' => 'Ahoj'])->streamedContent();

    expect($content)->toStartWith(TutorController::ERROR_MARKER)
        ->and(TutorMessage::query()->where('role', 'assistant')->exists())->toBeFalse();
});

it('merges consecutive user turns so the API accepts the history', function () {
    expect(Tutor::normalize([
        ['role' => 'assistant', 'content' => 'orphan'],
        ['role' => 'user', 'content' => 'a'],
        ['role' => 'user', 'content' => 'b'],
        ['role' => 'assistant', 'content' => 'c'],
    ]))->toBe([
        ['role' => 'user', 'content' => "a\n\nb"],
        ['role' => 'assistant', 'content' => 'c'],
    ]);
});

it('validates the question', function () {
    $this->post(route('tutor.ask', $this->module), ['message' => ''])->assertSessionHasErrors('message');
});
