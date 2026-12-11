<?php

namespace App\Domain\Llm;

/**
 * Provider-agnostic request. Features describe *what* they need; the gateway decides
 * model, budget and fallbacks.
 */
final readonly class LlmRequest
{
    /**
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     * @param  array<string, mixed>|null  $jsonSchema  constrain the answer to this JSON schema
     */
    public function __construct(
        public string $feature,
        public string $system,
        public array $messages,
        public int $maxTokens = 4096,
        public string $effort = 'medium',
        public ?array $jsonSchema = null,
    ) {}
}
