<?php

namespace App\Jobs;

use App\Domain\Llm\LlmException;
use App\Models\Retrospective;
use App\Models\User;
use App\Services\Ai\WeeklyReviewer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateWeeklyReview implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public readonly Retrospective $retrospective) {}

    public function handle(WeeklyReviewer $reviewer): void
    {
        $user = User::query()->first();

        if ($user === null) {
            return;
        }

        try {
            $reviewer->review($this->retrospective, $user);
        } catch (LlmException $e) {
            Log::warning('Weekly review not generated', ['error' => $e->getMessage()]);
        }
    }
}
