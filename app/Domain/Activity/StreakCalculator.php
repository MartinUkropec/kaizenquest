<?php

namespace App\Domain\Activity;

use Carbon\CarbonImmutable;

/**
 * Counts consecutive active days.
 *
 * Rules:
 * - a missed day is forgiven once per ISO week ("streak freeze", anti-burnout),
 * - a frozen day keeps the streak alive but does not add to its length,
 * - today never breaks the streak: it is still in progress.
 */
final class StreakCalculator
{
    public function __construct(private readonly int $freezesPerWeek = 1) {}

    /**
     * @param  iterable<string>  $activeDays  Y-m-d dates with qualifying activity
     */
    public function calculate(iterable $activeDays, CarbonImmutable $today): Streak
    {
        $active = [];
        foreach ($activeDays as $day) {
            $active[$day] = true;
        }

        $today = $today->startOfDay();
        $todayKey = $today->toDateString();
        $activeToday = isset($active[$todayKey]);

        $past = array_filter(array_keys($active), fn (string $d) => $d <= $todayKey);
        if ($past === []) {
            return new Streak(0, 0, false, true, []);
        }

        $current = 0;
        $longest = 0;
        $frozen = [];
        $freezesUsed = [];   // ISO week key => count, for the running streak

        for ($day = CarbonImmutable::parse(min($past)); $day->lte($today); $day = $day->addDay()) {
            $key = $day->toDateString();
            $week = $day->format('o-W');

            if (isset($active[$key])) {
                $current++;
                $longest = max($longest, $current);

                continue;
            }

            if ($key === $todayKey) {
                break; // today is not over yet
            }

            if (($freezesUsed[$week] ?? 0) < $this->freezesPerWeek && $current > 0) {
                $freezesUsed[$week] = ($freezesUsed[$week] ?? 0) + 1;
                $frozen[] = $key;

                continue;
            }

            $current = 0;
            $frozen = [];
            $freezesUsed = [];
        }

        $thisWeek = $today->format('o-W');

        return new Streak(
            current: $current,
            longest: $longest,
            activeToday: $activeToday,
            freezeAvailableThisWeek: ($freezesUsed[$thisWeek] ?? 0) < $this->freezesPerWeek,
            frozenDays: $current > 0 ? $frozen : [],
        );
    }
}
