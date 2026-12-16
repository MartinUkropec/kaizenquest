<?php

use App\Domain\Llm\CostCalculator;
use App\Domain\Llm\LlmException;
use App\Domain\Llm\LlmRequest;
use App\Models\LlmCall;
use App\Services\Llm\ClaudeCodeLlmClient;
use App\Services\Llm\LlmGateway;

// Symfony Process only passes on variables that are also in $_SERVER/$_ENV.
function fakeEnv(string $key, ?string $value): void
{
    if ($value === null) {
        putenv($key);
        unset($_SERVER[$key], $_ENV[$key]);

        return;
    }

    putenv("{$key}={$value}");
    $_SERVER[$key] = $_ENV[$key] = $value;
}

beforeEach(function () {
    $this->log = tempnam(sys_get_temp_dir(), 'fake-claude');
    fakeEnv('FAKE_CLAUDE_LOG', $this->log);
    fakeEnv('FAKE_CLAUDE_MODE', 'ok');
    fakeEnv('ANTHROPIC_API_KEY', 'sk-test-should-not-leak');

    $this->client = new ClaudeCodeLlmClient(
        binary: base_path('tests/Fixtures/fake-claude'),
        workingDirectory: sys_get_temp_dir().'/kaizen-claude-code-test',
        timeoutSeconds: 10,
    );
    $this->request = new LlmRequest('tutor', 'Si tútor.', [['role' => 'user', 'content' => 'Hlavné mesto?']], effort: 'low');
});

afterEach(function () {
    fakeEnv('FAKE_CLAUDE_LOG', null);
    fakeEnv('FAKE_CLAUDE_MODE', null);
    fakeEnv('ANTHROPIC_API_KEY', null);
    @unlink($this->log);
});

it('runs the CLI headless with tools disabled and parses usage', function () {
    $response = $this->client->complete($this->request, 'claude-opus-5-5');

    expect($response->text)->toBe('Bratislava')
        ->and($response->model)->toBe('claude-opus-5-5')
        ->and($response->inputTokens)->toBe(12)
        ->and($response->cacheReadTokens)->toBe(4);

    $log = file_get_contents($this->log);
    expect($log)
        ->toContain("-p\n--output-format\njson\n--model\nclaude-opus-5-5\n--effort\nlow\n--system-prompt\nSi tútor.")
        ->toContain("--tools\n\n--strict-mcp-config\n--disable-slash-commands\n--no-session-persistence")
        ->toContain("---STDIN---\nHlavné mesto?")
        ->toContain('---KEY:unset'); // never falls back to paid API billing
});

it('streams text deltas and returns the final response', function () {
    $stream = $this->client->stream($this->request, 'claude-opus-5-5');

    expect(iterator_to_array($stream, false))->toBe(['Ahoj ', 'svet'])
        ->and($stream->getReturn()->text)->toBe('Ahoj svet')
        ->and($stream->getReturn()->outputTokens)->toBe(2);
});

it('passes the JSON schema and returns structured output as JSON text', function () {
    fakeEnv('FAKE_CLAUDE_MODE', 'schema');
    $request = new LlmRequest('quiz', 's', [['role' => 'user', 'content' => 'q']], jsonSchema: ['type' => 'object']);

    $response = $this->client->complete($request, 'claude-opus-5-5');

    expect($response->json())->toBe(['answer' => 'Bratislava'])
        ->and(file_get_contents($this->log))->toContain("--json-schema\n{\"type\":\"object\"}");
});

it('explains how to log in when the CLI session expired', function () {
    fakeEnv('FAKE_CLAUDE_MODE', 'auth');

    expect(fn () => $this->client->complete($this->request, 'claude-opus-5-5'))
        ->toThrow(LlmException::class, 'Claude Code nie je prihlásený');
});

it('reports a crashed CLI', function () {
    fakeEnv('FAKE_CLAUDE_MODE', 'crash');

    expect(fn () => $this->client->complete($this->request, 'claude-opus-5-5'))
        ->toThrow(LlmException::class, 'boom');
});

it('reports a missing binary with a hint', function () {
    $client = new ClaudeCodeLlmClient('/nonexistent/claude', sys_get_temp_dir());

    expect(fn () => $client->complete($this->request, 'claude-opus-5-5'))
        ->toThrow(LlmException::class, 'CLAUDE_CODE_BINARY');
});

it('renders earlier turns as a transcript before the new message', function () {
    expect(ClaudeCodeLlmClient::prompt([
        ['role' => 'user', 'content' => 'Čo je token?'],
        ['role' => 'assistant', 'content' => 'Čo si myslíš ty?'],
        ['role' => 'user', 'content' => 'Kúsok slova.'],
    ]))->toContain("Ja: Čo je token?\n\nTútor: Čo si myslíš ty?")
        ->toEndWith("Moja nová správa:\n\nKúsok slova.");
});

it('ignores the USD budget and logs zero cost on a subscription', function () {
    LlmCall::query()->create(['feature' => 'x', 'model' => 'x', 'status' => 'ok', 'cost_usd' => 999]);

    $gateway = new LlmGateway($this->client, new CostCalculator(config('llm.pricing')), 'claude-opus-5-5', 'claude-opus-5', 10.0, metered: false);

    expect($gateway->complete($this->request)->text)->toBe('Bratislava')
        ->and(LlmCall::query()->latest('id')->first()->cost_usd)->toBe(0.0);
});
