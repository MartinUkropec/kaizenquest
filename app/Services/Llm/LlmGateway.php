<?php

namespace App\Services\Llm;

use App\Domain\Llm\BudgetExceeded;
use App\Domain\Llm\CostCalculator;
use App\Domain\Llm\LlmClient;
use App\Domain\Llm\LlmException;
use App\Domain\Llm\LlmRequest;
use App\Domain\Llm\LlmResponse;
use App\Models\LlmCall;
use Generator;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The only entry point features use for LLM calls. Adds what production AI systems need:
 * a monthly budget guard, a fallback model, and per-call logging of tokens, cost and latency.
 */
final class LlmGateway
{
    public function __construct(
        private readonly LlmClient $client,
        private readonly CostCalculator $costs,
        private readonly string $model,
        private readonly string $fallbackModel,
        private readonly float $monthlyBudget,
        // false when calls are covered by a subscription (Claude Code): no USD budget, cost 0.
        private readonly bool $metered = true,
    ) {}

    public function isMetered(): bool
    {
        return $this->metered;
    }

    public function complete(LlmRequest $request): LlmResponse
    {
        $this->guardBudget();

        foreach ($this->models() as $attempt => $model) {
            $started = hrtime(true);

            try {
                $response = $this->client->complete($request, $model);
            } catch (Throwable $e) {
                $this->logFailure($request, $model, $started, $e);

                if ($e instanceof LlmException) {
                    throw $e; // already a user-facing message (e.g. CLI not logged in)
                }

                if ($attempt === 0 && $this->isRetryable($e)) {
                    continue;
                }

                throw new LlmException('AI je momentálne nedostupná. Skús to o chvíľu.', previous: $e);
            }

            $this->log($request, $response, $started);

            if (! $response->isRefusal()) {
                return $response;
            }
        }

        throw new LlmException('Model odmietol odpovedať ani so záložným modelom. Skús otázku preformulovať.');
    }

    /**
     * Streams the primary model only: a half-streamed answer cannot be transparently
     * replaced, so a refusal is reported to the user instead of silently retried.
     *
     * @return Generator<int, string, mixed, LlmResponse>
     */
    public function stream(LlmRequest $request): Generator
    {
        $this->guardBudget();
        $started = hrtime(true);

        try {
            $generator = $this->client->stream($request, $this->model);
            yield from $generator;
            $response = $generator->getReturn();
        } catch (Throwable $e) {
            $this->logFailure($request, $this->model, $started, $e);

            if ($e instanceof LlmException) {
                throw $e;
            }

            throw new LlmException('AI je momentálne nedostupná. Skús to o chvíľu.', previous: $e);
        }

        $this->log($request, $response, $started);

        return $response;
    }

    public function spentThisMonth(): float
    {
        return (float) LlmCall::query()->where('created_at', '>=', now()->startOfMonth())->sum('cost_usd');
    }

    public function monthlyBudget(): float
    {
        return $this->monthlyBudget;
    }

    private function guardBudget(): void
    {
        if (! $this->metered) {
            return;
        }

        $spent = $this->spentThisMonth();

        if ($spent >= $this->monthlyBudget) {
            throw BudgetExceeded::forMonth($spent, $this->monthlyBudget);
        }
    }

    /**
     * @return list<string>
     */
    private function models(): array
    {
        return array_values(array_unique([$this->model, $this->fallbackModel]));
    }

    private function isRetryable(Throwable $e): bool
    {
        // Overloaded / server errors are worth one retry on another model; client errors are not.
        $code = (int) $e->getCode();

        return $code === 0 || $code === 429 || $code >= 500;
    }

    private function log(LlmRequest $request, LlmResponse $response, int|float $started): void
    {
        LlmCall::query()->create([
            'feature' => $request->feature,
            'model' => $response->model,
            'status' => $response->isRefusal() ? 'refused' : 'ok',
            'stop_reason' => $response->stopReason,
            'input_tokens' => $response->inputTokens,
            'output_tokens' => $response->outputTokens,
            'cache_read_tokens' => $response->cacheReadTokens,
            'cache_write_tokens' => $response->cacheWriteTokens,
            'cost_usd' => $this->metered ? $this->costs->cost($response) : 0,
            'latency_ms' => $this->elapsedMs($started),
        ]);
    }

    private function logFailure(LlmRequest $request, string $model, int|float $started, Throwable $e): void
    {
        Log::warning('LLM call failed', ['feature' => $request->feature, 'model' => $model, 'error' => $e->getMessage()]);

        LlmCall::query()->create([
            'feature' => $request->feature,
            'model' => $model,
            'status' => 'error',
            'latency_ms' => $this->elapsedMs($started),
            'error' => mb_substr($e::class.': '.$e->getMessage(), 0, 500),
        ]);
    }

    private function elapsedMs(int|float $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
