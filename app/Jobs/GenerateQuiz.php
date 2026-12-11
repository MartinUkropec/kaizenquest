<?php

namespace App\Jobs;

use App\Domain\Llm\LlmException;
use App\Models\Quiz;
use App\Services\Ai\QuizGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateQuiz implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public readonly Quiz $quiz) {}

    public function handle(QuizGenerator $generator): void
    {
        try {
            $generator->generate($this->quiz);
        } catch (LlmException $e) {
            $this->quiz->update(['status' => Quiz::FAILED, 'error' => mb_substr($e->getMessage(), 0, 255)]);
        }
    }

    public function failed(Throwable $e): void
    {
        $this->quiz->update(['status' => Quiz::FAILED, 'error' => 'Generovanie zlyhalo.']);
    }
}
