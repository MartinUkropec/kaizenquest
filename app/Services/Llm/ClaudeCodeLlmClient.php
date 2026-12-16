<?php

namespace App\Services\Llm;

use App\Domain\Llm\LlmClient;
use App\Domain\Llm\LlmException;
use App\Domain\Llm\LlmRequest;
use App\Domain\Llm\LlmResponse;
use Generator;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Runs Claude through the locally installed Claude Code CLI in headless mode (`claude -p`),
 * so AI features use the developer's Claude subscription instead of metered API tokens.
 *
 * Local use only: it needs the CLI installed and logged in on this machine.
 *
 * The CLI is locked down because user notes end up in the prompt: no tools, no MCP servers,
 * no slash commands or skills, no saved sessions, and an empty working directory so no
 * CLAUDE.md is picked up. ANTHROPIC_API_KEY is removed from the child environment so the
 * CLI cannot silently fall back to paid API billing.
 */
final class ClaudeCodeLlmClient implements LlmClient
{
    public function __construct(
        private readonly string $binary,
        private readonly string $workingDirectory,
        private readonly int $timeoutSeconds = 300,
    ) {}

    public function complete(LlmRequest $request, string $model): LlmResponse
    {
        $process = $this->process($request, $model, 'json');
        $this->run($process);

        return $this->toResponse($this->decode($process->getOutput()), $model);
    }

    public function stream(LlmRequest $request, string $model): Generator
    {
        $process = $this->process($request, $model, 'stream-json');
        $process->start();

        $buffer = '';
        $result = null;
        $streamed = false;

        try {
            foreach ($process->getIterator(Process::ITER_SKIP_ERR) as $chunk) {
                $buffer .= $chunk;

                while (($newline = strpos($buffer, "\n")) !== false) {
                    $line = trim(substr($buffer, 0, $newline));
                    $buffer = substr($buffer, $newline + 1);
                    $event = $line === '' ? null : json_decode($line, true);

                    if (! is_array($event)) {
                        continue;
                    }

                    $delta = $this->textDelta($event);

                    if ($delta !== null) {
                        $streamed = true;

                        yield $delta;
                    }

                    if (($event['type'] ?? null) === 'result') {
                        $result = $event;
                    }
                }
            }

            $process->wait();
        } catch (ProcessTimedOutException) {
            throw new LlmException('Claude Code neodpovedal včas. Skús to znova.');
        }

        if ($result === null) {
            throw $this->failure($process);
        }

        $response = $this->toResponse($result, $model);

        if (! $streamed && $response->text !== '') {
            yield $response->text;
        }

        return $response;
    }

    private function process(LlmRequest $request, string $model, string $format): Process
    {
        if (! is_dir($this->workingDirectory)) {
            mkdir($this->workingDirectory, 0o755, true);
        }

        $command = [
            $this->binary, '-p',
            '--output-format', $format,
            '--model', $model,
            '--effort', $request->effort,
            '--system-prompt', $request->system,
            '--tools', '',
            '--strict-mcp-config',
            '--disable-slash-commands',
            '--no-session-persistence',
        ];

        if ($format === 'stream-json') {
            array_push($command, '--verbose', '--include-partial-messages');
        }

        if ($request->jsonSchema !== null) {
            array_push($command, '--json-schema', (string) json_encode($request->jsonSchema));
        }

        $process = new Process($command, $this->workingDirectory, [
            'ANTHROPIC_API_KEY' => false,
            'HOME' => $this->home(),
        ], $this->prompt($request->messages), $this->timeoutSeconds);

        return $process;
    }

    private function run(Process $process): void
    {
        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new LlmException('Claude Code neodpovedal včas. Skús to znova.');
        }

        if ($process->getOutput() === '') {
            throw $this->failure($process);
        }
    }

    /**
     * The CLI takes one prompt, so earlier turns are rendered as a transcript before the
     * latest user message.
     *
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     */
    public static function prompt(array $messages): string
    {
        $last = array_pop($messages);

        if ($last === null) {
            return '';
        }

        if ($messages === []) {
            return $last['content'];
        }

        $transcript = implode("\n\n", array_map(
            fn (array $m) => ($m['role'] === 'assistant' ? 'Tútor' : 'Ja').": {$m['content']}",
            $messages,
        ));

        return "Doterajšia konverzácia:\n\n{$transcript}\n\n---\n\nMoja nová správa:\n\n{$last['content']}";
    }

    /**
     * @param  array<mixed>  $event
     */
    private function textDelta(array $event): ?string
    {
        if (($event['type'] ?? null) !== 'stream_event') {
            return null;
        }

        $inner = $event['event'] ?? null;

        if (! is_array($inner) || ($inner['type'] ?? null) !== 'content_block_delta') {
            return null;
        }

        $delta = $inner['delta'] ?? null;

        return is_array($delta) && ($delta['type'] ?? null) === 'text_delta' && is_string($delta['text'] ?? null)
            ? $delta['text']
            : null;
    }

    /**
     * @return array<mixed>
     */
    private function decode(string $output): array
    {
        $decoded = json_decode(trim($output), true);

        if (! is_array($decoded)) {
            throw new LlmException('Claude Code vrátil neočakávaný výstup.');
        }

        return $decoded;
    }

    /**
     * @param  array<mixed>  $result
     */
    private function toResponse(array $result, string $model): LlmResponse
    {
        if (($result['is_error'] ?? false) === true) {
            $message = is_string($result['result'] ?? null) ? $result['result'] : 'neznáma chyba';

            if (str_contains(strtolower($message), 'auth') || str_contains(strtolower($message), 'login')) {
                throw new LlmException('Claude Code nie je prihlásený. Spusti v termináli `claude` a prihlás sa cez /login.');
            }

            throw new LlmException("Claude Code zlyhal: {$message}");
        }

        $structured = $result['structured_output'] ?? null;
        $text = $structured !== null
            ? (string) json_encode($structured, JSON_UNESCAPED_UNICODE)
            : (is_string($result['result'] ?? null) ? $result['result'] : '');

        /** @var array<string, int> $usage */
        $usage = is_array($result['usage'] ?? null) ? $result['usage'] : [];
        $models = is_array($result['modelUsage'] ?? null) ? array_keys($result['modelUsage']) : [];

        return new LlmResponse(
            text: $text,
            model: is_string($models[0] ?? null) ? $models[0] : $model,
            stopReason: is_string($result['stop_reason'] ?? null) ? $result['stop_reason'] : 'end_turn',
            inputTokens: (int) ($usage['input_tokens'] ?? 0),
            outputTokens: (int) ($usage['output_tokens'] ?? 0),
            cacheReadTokens: (int) ($usage['cache_read_input_tokens'] ?? 0),
            cacheWriteTokens: (int) ($usage['cache_creation_input_tokens'] ?? 0),
        );
    }

    private function failure(Process $process): LlmException
    {
        $error = trim($process->getErrorOutput());

        if (in_array($process->getExitCode(), [126, 127], true) || str_contains($error, 'No such file') || str_contains($error, 'not found')) {
            return new LlmException("Claude Code CLI sa nenašiel ({$this->binary}). Nastav CLAUDE_CODE_BINARY v .env.");
        }

        return new LlmException('Claude Code zlyhal'.($error !== '' ? ': '.mb_substr($error, 0, 200) : '.'));
    }

    private function home(): string
    {
        $home = getenv('HOME');

        if (is_string($home) && $home !== '') {
            return $home;
        }

        // PHP-FPM (e.g. Herd) may run without HOME; the CLI needs it to find its login.
        $user = function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid()) : false;

        return is_array($user) ? $user['dir'] : sys_get_temp_dir();
    }
}
