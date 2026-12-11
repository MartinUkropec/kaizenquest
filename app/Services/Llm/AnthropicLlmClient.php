<?php

namespace App\Services\Llm;

use Anthropic\Client;
use Anthropic\Lib\Streaming\MessageAccumulator;
use Anthropic\Messages\Message;
use Anthropic\Messages\RawContentBlockDeltaEvent;
use Anthropic\Messages\TextBlock;
use Anthropic\Messages\TextDelta;
use App\Domain\Llm\LlmClient;
use App\Domain\Llm\LlmRequest;
use App\Domain\Llm\LlmResponse;
use Closure;
use Generator;

/**
 * Anthropic Messages API via the official PHP SDK.
 *
 * The system prompt is marked cacheable: the tutor resends the same module context on
 * every turn, so cache reads make follow-up questions much cheaper.
 */
final class AnthropicLlmClient implements LlmClient
{
    private ?Client $client = null;

    /**
     * @param  Closure(): Client  $factory  the SDK client is built lazily, on the first call,
     *                                      so pages render even before credentials are set up
     */
    public function __construct(private readonly Closure $factory) {}

    public function complete(LlmRequest $request, string $model): LlmResponse
    {
        $message = $this->client()->messages->create(...$this->params($request, $model));

        return $this->toResponse($message);
    }

    public function stream(LlmRequest $request, string $model): Generator
    {
        $stream = $this->client()->messages->createStream(...$this->params($request, $model));
        $accumulator = MessageAccumulator::forMessages();

        foreach ($stream as $event) {
            $accumulator->accumulate($event);

            if ($event instanceof RawContentBlockDeltaEvent && $event->delta instanceof TextDelta) {
                yield $event->delta->text;
            }
        }

        /** @var Message $message */
        $message = $accumulator->message();

        return $this->toResponse($message);
    }

    private function client(): Client
    {
        return $this->client ??= ($this->factory)();
    }

    /**
     * @return array<string, mixed>
     */
    private function params(LlmRequest $request, string $model): array
    {
        $outputConfig = ['effort' => $request->effort];

        if ($request->jsonSchema !== null) {
            $outputConfig['format'] = ['type' => 'json_schema', 'schema' => $request->jsonSchema];
        }

        return [
            'model' => $model,
            'maxTokens' => $request->maxTokens,
            'system' => [
                ['type' => 'text', 'text' => $request->system, 'cacheControl' => ['type' => 'ephemeral']],
            ],
            'messages' => $request->messages,
            'outputConfig' => $outputConfig,
        ];
    }

    private function toResponse(Message $message): LlmResponse
    {
        $text = '';

        foreach ($message->content as $block) {
            if ($block instanceof TextBlock) {
                $text .= $block->text;
            }
        }

        return new LlmResponse(
            text: $text,
            model: $message->model,
            stopReason: $message->stopReason,
            inputTokens: $message->usage->inputTokens,
            outputTokens: $message->usage->outputTokens,
            cacheReadTokens: $message->usage->cacheReadInputTokens ?? 0,
            cacheWriteTokens: $message->usage->cacheCreationInputTokens ?? 0,
        );
    }
}
