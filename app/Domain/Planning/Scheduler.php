<?php

namespace App\Domain\Planning;

use Carbon\CarbonImmutable;

/**
 * Lays work items (modules) sequentially onto a calendar according to the weekly capacity.
 *
 * Pure and deterministic: works in whole minutes to avoid float drift, no database access.
 */
final class Scheduler
{
    /** Safety net against endless loops with absurd inputs (~30 years). */
    private const int MAX_DAYS = 11_000;

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, float>  $hoursByKey  ordered work items => hours of work
     * @return array<TKey, ScheduledSlot>
     */
    public function schedule(array $hoursByKey, CarbonImmutable $from, Capacity $capacity): array
    {
        $day = $from->startOfDay();
        $leftToday = $capacity->minutesOn($day);
        $daysWalked = 0;
        $slots = [];

        foreach ($hoursByKey as $key => $hours) {
            $minutes = (int) round(max(0.0, $hours) * 60);

            if ($minutes === 0) {
                $slots[$key] = new ScheduledSlot($day, $day, 0.0);

                continue;
            }

            $start = null;

            while ($minutes > 0) {
                if ($leftToday === 0) {
                    $day = $day->addDay();
                    $leftToday = $capacity->minutesOn($day);

                    if (++$daysWalked > self::MAX_DAYS) {
                        throw new \RuntimeException('Schedule exceeds the supported horizon.');
                    }

                    continue;
                }

                $start ??= $day;
                $used = min($minutes, $leftToday);
                $minutes -= $used;
                $leftToday -= $used;
            }

            /** @var CarbonImmutable $start */
            $slots[$key] = new ScheduledSlot($start, $day, round($hours, 2));
        }

        return $slots;
    }

    /**
     * Hours that should have been studied from $from up to and including $until, capped at $totalHours.
     */
    public function plannedHoursUntil(CarbonImmutable $from, CarbonImmutable $until, Capacity $capacity, float $totalHours): float
    {
        if ($until->lt($from->startOfDay())) {
            return 0.0;
        }

        $cap = (int) round($totalHours * 60);
        $minutes = 0;

        for ($day = $from->startOfDay(); $day->lte($until) && $minutes < $cap; $day = $day->addDay()) {
            $minutes += $capacity->minutesOn($day);
        }

        return round(min($minutes, $cap) / 60, 2);
    }
}
