<?php

namespace App\Domain\Gamification;

use App\Enums\TaskType;

/**
 * XP scales with the kind of work (projects ship something) and its difficulty.
 */
final class XpRules
{
    public const int RETROSPECTIVE = 30;

    public function forTask(TaskType $type, int $difficulty): int
    {
        $base = match ($type) {
            TaskType::Learn => 20,
            TaskType::Practice => 40,
            TaskType::Project => 100,
        };

        $multiplier = match (max(1, min(3, $difficulty))) {
            1 => 1.0,
            2 => 1.5,
            default => 2.0,
        };

        return (int) round($base * $multiplier);
    }
}
