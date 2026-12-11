<?php

namespace App\Domain\Gamification;

/**
 * Career-step levels. Thresholds are calibrated against the seeded curriculum (~12.6k XP from
 * tasks plus weekly retrospectives): level 4 ≈ end of phase 1, level 6 ≈ end of the plan.
 */
final class LevelResolver
{
    /** @var list<array{int, string}> [min XP, title] */
    public const array LEVELS = [
        [0, 'Medior Laravel dev'],
        [600, 'AI-augmented dev'],
        [2_500, 'AI Integration Engineer'],
        [5_000, 'AI Automation Engineer'],
        [9_000, 'AI Systems Engineer'],
        [13_000, 'AI Platform & Security Engineer'],
    ];

    public function resolve(int $xp): Level
    {
        $xp = max(0, $xp);
        $index = 0;

        foreach (self::LEVELS as $i => [$min]) {
            if ($xp >= $min) {
                $index = $i;
            }
        }

        $next = self::LEVELS[$index + 1] ?? null;

        return new Level(
            number: $index + 1,
            title: self::LEVELS[$index][1],
            minXp: self::LEVELS[$index][0],
            nextMinXp: $next[0] ?? null,
            nextTitle: $next[1] ?? null,
            xp: $xp,
        );
    }
}
