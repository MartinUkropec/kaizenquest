<?php

namespace App\Domain\Gamification;

/**
 * Everything badge rules need, decoupled from Eloquent so the rules stay unit-testable.
 */
final readonly class ProgressSnapshot
{
    /**
     * @param  list<string>  $completedModules  slugs of modules with all non-skipped tasks done
     * @param  list<string>  $completedPhases  slugs of phases with all modules completed
     */
    public function __construct(
        public int $completedTasks = 0,
        public float $loggedHours = 0.0,
        public int $longestStreak = 0,
        public int $retrospectives = 0,
        public array $completedModules = [],
        public array $completedPhases = [],
    ) {}

    public function moduleCompleted(string $slug): bool
    {
        return in_array($slug, $this->completedModules, true);
    }

    public function phaseCompleted(string $slug): bool
    {
        return in_array($slug, $this->completedPhases, true);
    }
}
