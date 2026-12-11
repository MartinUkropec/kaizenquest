<?php

namespace App\Domain\Llm;

/**
 * Prices a call from token usage. Unknown models cost 0 but are logged, so they show up.
 */
final class CostCalculator
{
    private const float CACHE_WRITE_MULTIPLIER = 1.25;

    /**
     * @param  array<string, array{input: float, output: float, cache_read: float}>  $pricing  USD per 1M tokens
     */
    public function __construct(private readonly array $pricing) {}

    public function cost(LlmResponse $response): float
    {
        $price = $this->pricing[$response->model] ?? null;

        if ($price === null) {
            return 0.0;
        }

        $usd = $response->inputTokens * $price['input']
            + $response->outputTokens * $price['output']
            + $response->cacheReadTokens * $price['cache_read']
            + $response->cacheWriteTokens * $price['input'] * self::CACHE_WRITE_MULTIPLIER;

        return round($usd / 1_000_000, 6);
    }
}
