<?php

use App\Jobs\GenerateQuiz;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\ReviewItem;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

function quizJson(int $count = 5): string
{
    return json_encode(['questions' => array_map(fn ($i) => [
        'question' => "Otázka {$i}?",
        'options' => ["A{$i}", "B{$i}", "C{$i}", "D{$i}"],
        'correct_index' => $i % 4,
        'explanation' => "Pretože {$i}.",
    ], range(1, $count))]);
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->module = Module::factory()->create();
    Task::factory()->for($this->module)->create(['notes' => str_repeat('Tool calling a JSON schema. ', 20)]);
});

it('queues quiz generation from notes', function () {
    Queue::fake();

    $this->post(route('quizzes.store', $this->module))->assertRedirect();

    expect(Quiz::query()->sole()->status)->toBe(Quiz::PENDING);
    Queue::assertPushed(GenerateQuiz::class);
});

it('does not queue a second quiz while one is pending', function () {
    Queue::fake();

    $this->post(route('quizzes.store', $this->module));
    $this->post(route('quizzes.store', $this->module));

    Queue::assertPushed(GenerateQuiz::class, 1);
});

it('refuses to generate a quiz without enough notes', function () {
    Queue::fake();
    $empty = Module::factory()->create();

    $this->post(route('quizzes.store', $empty));

    expect(Quiz::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('stores five validated questions using structured output', function () {
    $this->llm->pushText(quizJson());
    $quiz = Quiz::query()->create(['module_id' => $this->module->id, 'status' => Quiz::PENDING, 'notes_hash' => 'x']);

    GenerateQuiz::dispatchSync($quiz);

    expect($quiz->refresh()->status)->toBe(Quiz::READY)
        ->and($quiz->questions)->toHaveCount(5)
        ->and($this->llm->sent[0]['request']->jsonSchema)->not->toBeNull();
});

it('marks the quiz failed when the model output breaks the contract', function (string $output) {
    $this->llm->pushText($output);
    $quiz = Quiz::query()->create(['module_id' => $this->module->id, 'status' => Quiz::PENDING, 'notes_hash' => 'x']);

    GenerateQuiz::dispatchSync($quiz);

    expect($quiz->refresh()->status)->toBe(Quiz::FAILED)
        ->and($quiz->questions()->count())->toBe(0);
})->with([
    'too few questions' => fn () => quizJson(4),
    'not json' => 'Prepáč, tu je kvíz: ...',
    'answer index out of range' => fn () => str_replace('"correct_index":1', '"correct_index":7', quizJson()),
]);

it('hides the correct answer until the question is answered', function () {
    $quiz = Quiz::query()->create(['module_id' => $this->module->id, 'status' => Quiz::READY, 'notes_hash' => 'x']);
    $quiz->questions()->create(['question' => 'Q?', 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 2, 'explanation' => 'E']);

    $this->get(route('modules.show', $this->module))->assertInertia(fn (Assert $page) => $page
        ->where('ai.quiz.questions.0.correct_index', null)
        ->where('ai.quiz.questions.0.explanation', null));
});

it('sends a wrong answer to spaced repetition, due tomorrow', function () {
    $this->travelTo(now()->setDate(2026, 3, 2));
    $quiz = Quiz::query()->create(['module_id' => $this->module->id, 'status' => Quiz::READY, 'notes_hash' => 'x']);
    $wrong = $quiz->questions()->create(['question' => 'Q1', 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 0, 'explanation' => 'E']);
    $right = $quiz->questions()->create(['question' => 'Q2', 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 1, 'explanation' => 'E']);

    $this->put(route('quizzes.answer', $wrong), ['answer' => 3]);
    $this->put(route('quizzes.answer', $right), ['answer' => 1]);

    $item = ReviewItem::query()->sole();
    expect($item->quiz_question_id)->toBe($wrong->id)
        ->and($item->due_on->toDateString())->toBe('2026-03-03')
        ->and($quiz->refresh()->completed_at)->not->toBeNull();
});

it('does not accept a second answer', function () {
    $quiz = Quiz::query()->create(['module_id' => $this->module->id, 'status' => Quiz::READY, 'notes_hash' => 'x']);
    $q = $quiz->questions()->create(['question' => 'Q', 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 0, 'explanation' => 'E', 'answered_index' => 1]);

    $this->put(route('quizzes.answer', $q), ['answer' => 0])->assertStatus(409);
});

it('moves a review item up the ladder or back to the start', function (int $answer, int $expectedStep, string $expectedDue) {
    $this->travelTo(now()->setDate(2026, 3, 2));
    $quiz = Quiz::query()->create(['module_id' => $this->module->id, 'status' => Quiz::READY, 'notes_hash' => 'x']);
    $q = QuizQuestion::query()->create(['quiz_id' => $quiz->id, 'question' => 'Q', 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 2, 'explanation' => 'E']);
    $item = ReviewItem::query()->create(['quiz_question_id' => $q->id, 'step' => 1, 'due_on' => '2026-03-02']);

    $this->put(route('reviews.answer', $item), ['answer' => $answer])->assertRedirect();

    expect($item->refresh()->step)->toBe($expectedStep)
        ->and($item->due_on->toDateString())->toBe($expectedDue);
})->with([
    'correct: 7 days' => [2, 2, '2026-03-09'],
    'wrong: back to 1 day' => [0, 0, '2026-03-03'],
]);

it('shows only due review items and shares the count', function () {
    $quiz = Quiz::query()->create(['module_id' => $this->module->id, 'status' => Quiz::READY, 'notes_hash' => 'x']);
    foreach (['yesterday' => now()->subDay(), 'later' => now()->addDays(3)] as $label => $due) {
        $q = QuizQuestion::query()->create(['quiz_id' => $quiz->id, 'question' => $label, 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 0, 'explanation' => 'E']);
        ReviewItem::query()->create(['quiz_question_id' => $q->id, 'due_on' => $due]);
    }

    $this->get(route('reviews.index'))->assertInertia(fn (Assert $page) => $page
        ->component('reviews/Index')
        ->has('due', 1)
        ->where('due.0.question', 'yesterday')
        ->where('upcoming', 1)
        ->where('reviewsDue', 1));
});
