<?php

namespace App\Domain\Llm;

use Generator;

interface LlmClient
{
    public function complete(LlmRequest $request, string $model): LlmResponse;

    /**
     * Yields text deltas as they arrive; the generator's return value is the final response.
     *
     * @return Generator<int, string, mixed, LlmResponse>
     */
    public function stream(LlmRequest $request, string $model): Generator;
}
