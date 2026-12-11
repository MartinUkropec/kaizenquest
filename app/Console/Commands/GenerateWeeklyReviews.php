<?php

namespace App\Console\Commands;

use App\Jobs\GenerateWeeklyReview;
use App\Models\Retrospective;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('kaizen:weekly-review')]
#[Description('Queue the AI weekly review for this week\'s retrospective if it has none yet')]
class GenerateWeeklyReviews extends Command
{
    public function handle(): int
    {
        $retro = Retrospective::query()
            ->whereDate('week_start', CarbonImmutable::today()->startOfWeek())
            ->whereNull('ai_feedback_at')
            ->first();

        if ($retro === null) {
            $this->components->info('Nothing to review.');

            return self::SUCCESS;
        }

        GenerateWeeklyReview::dispatch($retro);
        $this->components->info('Weekly review queued.');

        return self::SUCCESS;
    }
}
