<?php

namespace App\Actions\Gamification;

use App\Domain\Activity\StreakCalculator;
use App\Domain\Gamification\Badge;
use App\Domain\Gamification\ProgressSnapshot;
use App\Domain\Progress\ProgressCalculator;
use App\Models\EarnedBadge;
use App\Models\Module;
use App\Models\Phase;
use App\Models\Retrospective;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Support\ActivityLog;
use App\Support\Celebrations;
use Carbon\CarbonImmutable;

/**
 * Evaluates automatic badges against the current state and stores newly earned ones.
 * Badges are never revoked: a milestone reached stays reached.
 */
final class AwardBadges
{
    public function __construct(
        private readonly ProgressCalculator $progress,
        private readonly StreakCalculator $streaks,
        private readonly ActivityLog $activity,
        private readonly Celebrations $celebrations,
    ) {}

    /**
     * @return list<Badge> newly earned badges
     */
    public function handle(): array
    {
        $earned = EarnedBadge::query()->pluck('badge_key')->all();
        $snapshot = $this->snapshot();
        $new = [];

        foreach (Badge::cases() as $badge) {
            if (in_array($badge->value, $earned, true) || ! $badge->isEarned($snapshot)) {
                continue;
            }

            $this->grant($badge);
            $new[] = $badge;
        }

        return $new;
    }

    public function grant(Badge $badge): void
    {
        EarnedBadge::query()->firstOrCreate(['badge_key' => $badge->value], ['earned_at' => now()]);
        $this->celebrations->add("Odznak: {$badge->title()}", $badge->description());
    }

    public function snapshot(): ProgressSnapshot
    {
        $phases = Phase::query()->with('modules.tasks')->get();
        $completedModules = [];
        $completedPhases = [];

        foreach ($phases as $phase) {
            $phaseDone = $phase->modules->isNotEmpty();

            foreach ($phase->modules as $module) {
                if ($this->isComplete($module)) {
                    $completedModules[] = $module->slug;
                } else {
                    $phaseDone = false;
                }
            }

            if ($phaseDone) {
                $completedPhases[] = $phase->slug;
            }
        }

        return new ProgressSnapshot(
            completedTasks: Task::query()->where('status', 'done')->count(),
            loggedHours: (int) TimeEntry::query()->finished()->sum('minutes') / 60,
            longestStreak: $this->streaks->calculate($this->activity->activeDays(), CarbonImmutable::today())->longest,
            retrospectives: Retrospective::query()->count(),
            completedModules: $completedModules,
            completedPhases: $completedPhases,
        );
    }

    private function isComplete(Module $module): bool
    {
        $progress = $this->progress->forTasks($module->tasks);

        return $progress->totalCount > 0 && $progress->doneCount === $progress->totalCount;
    }
}
