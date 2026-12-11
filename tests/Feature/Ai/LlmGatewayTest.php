<?php

use App\Domain\Llm\BudgetExceeded;
use App\Domain\Llm\LlmException;
use App\Domain\Llm\LlmRequest;
use App\Domain\Llm\LlmResponse;
use App\Models\LlmCall;
use App\Services\Llm\LlmGateway;

beforeEach(function () {
    config([
        'llm.model' => 'claude-opus-5-5',
        'llm.fallback_model' => 'claude-opus-5',
        'llm.monthly_budget_usd' => 10.0,
        'llm.pricing' => ['claude-opus-5-5' => ['input' => 4.0, 'output' => 20.0, 'cache_read' => 0.2]],
    ]);
    $this->request = new LlmRequest('tutor', 'system', [['role' => 'user', 'content' => 'Ahoj']]);
});

it('logs every call with tokens, cost and latency', function () {
    $this->llm->pushText('Odpoveď', in: 1000, out: 500);

    $response = app(LlmGateway::class)->complete($this->request);

    expect($response->text)->toBe('Odpoveď');

    $call = LlmCall::query()->sole();
    expect($call->feature)->toBe('tutor')
        ->and($call->status)->toBe('ok')
        ->and($call->input_tokens)->toBe(1000)
        ->and($call->cost_usd)->toBe(0.014);
});

it('refuses to call the model once the monthly budget is spent', function () {
    LlmCall::query()->create(['feature' => 'quiz', 'model' => 'x', 'status' => 'ok', 'cost_usd' => 10.0]);

    expect(fn () => app(LlmGateway::class)->complete($this->request))->toThrow(BudgetExceeded::class);
    expect($this->llm->sent)->toBeEmpty();
});

it('does not count last month towards the budget', function () {
    LlmCall::query()->create(['feature' => 'quiz', 'model' => 'x', 'status' => 'ok', 'cost_usd' => 50.0])
        ->forceFill(['created_at' => now()->subMonthNoOverflow()->startOfMonth()])->save();
    $this->llm->pushText('ok');

    expect(app(LlmGateway::class)->complete($this->request)->text)->toBe('ok');
});

it('falls back to the second model when the primary refuses', function () {
    $this->llm
        ->push(new LlmResponse('', 'claude-opus-5-5', 'refusal', 10, 0))
        ->pushText('Záložná odpoveď', model: 'claude-opus-5');

    $response = app(LlmGateway::class)->complete($this->request);

    expect($response->text)->toBe('Záložná odpoveď')
        ->and(array_column($this->llm->sent, 'model'))->toBe(['claude-opus-5-5', 'claude-opus-5'])
        ->and(LlmCall::query()->pluck('status')->all())->toBe(['refused', 'ok']);
});

it('falls back on a server error and logs the failure', function () {
    $this->llm->push(new RuntimeException('overloaded', 529))->pushText('ok', model: 'claude-opus-5');

    expect(app(LlmGateway::class)->complete($this->request)->text)->toBe('ok')
        ->and(LlmCall::query()->where('status', 'error')->value('error'))->toContain('overloaded');
});

it('does not retry client errors', function () {
    $this->llm->push(new RuntimeException('bad request', 400));

    expect(fn () => app(LlmGateway::class)->complete($this->request))->toThrow(LlmException::class);
    expect($this->llm->sent)->toHaveCount(1);
});

it('streams chunks and logs the call when the stream ends', function () {
    $this->llm->pushText('Jedna dva tri');

    $stream = app(LlmGateway::class)->stream($this->request);
    $text = implode('', iterator_to_array($stream, false));

    expect($text)->toBe('Jedna dva tri')
        ->and($stream->getReturn()->text)->toBe('Jedna dva tri')
        ->and(LlmCall::query()->count())->toBe(1);
});
