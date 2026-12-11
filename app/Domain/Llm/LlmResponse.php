<?php

namespace App\Domain\Llm;

final readonly class LlmResponse
{
    public function __construct(
        public string $text,
        public string $model,
        public ?string $stopReason,
        public int $inputTokens,
        public int $outputTokens,
        public int $cacheReadTokens = 0,
        public int $cacheWriteTokens = 0,
    ) {}

    public function isRefusal(): bool
    {
        return $this->stopReason === 'refusal';
    }

    /**
     * @return array<mixed>
     */
    public function json(): array
    {
        $decoded = json_decode($this->text, true);

        if (! is_array($decoded)) {
            throw new LlmException('Model nevrátil platný JSON.');
        }

        return $decoded;
    }
}
