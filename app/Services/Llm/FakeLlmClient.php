<?php

namespace App\Services\Llm;

use App\Domain\Llm\LlmClient;
use App\Domain\Llm\LlmRequest;
use App\Domain\Llm\LlmResponse;
use Closure;
use Generator;
use RuntimeException;

/**
 * Test double: returns queued responses (or throws queued exceptions) and records requests.
 */
final class FakeLlmClient implements LlmClient
{
    /** @var list<LlmResponse|\Throwable|Closure(LlmRequest, string): LlmResponse> */
    private array $queue = [];

    /** @var list<array{request: LlmRequest, model: string}> */
    public array $sent = [];

    public function push(LlmResponse|\Throwable|Closure $response): self
    {
        $this->queue[] = $response;

        return $this;
    }

    public function pushText(string $text, string $model = 'claude-opus-5-5', int $in = 100, int $out = 50): self
    {
        return $this->push(new LlmResponse($text, $model, 'end_turn', $in, $out));
    }

    public function complete(LlmRequest $request, string $model): LlmResponse
    {
        $this->sent[] = ['request' => $request, 'model' => $model];
        $next = array_shift($this->queue) ?? throw new RuntimeException('FakeLlmClient: no queued response.');

        if ($next instanceof \Throwable) {
            throw $next;
        }

        return $next instanceof Closure ? $next($request, $model) : $next;
    }

    public function stream(LlmRequest $request, string $model): Generator
    {
        $response = $this->complete($request, $model);

        foreach (preg_split('/(?<= )/u', $response->text) ?: [] as $chunk) {
            yield $chunk;
        }

        return $response;
    }
}
