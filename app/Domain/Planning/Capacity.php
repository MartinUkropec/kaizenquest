<?php

namespace App\Domain\Planning;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Weekly study capacity: how many hours per week, spread evenly over chosen ISO weekdays.
 */
final readonly class Capacity
{
    /** Monday to Friday. */
    public const array DEFAULT_DAYS = [1, 2, 3, 4, 5];

    /** @var list<int> */
    public array $studyDays;

    /**
     * @param  array<int, int>  $studyDays  ISO-8601 weekdays (1 = Monday ... 7 = Sunday)
     */
    public function __construct(public float $weeklyHours, array $studyDays)
    {
        if ($weeklyHours <= 0) {
            throw new InvalidArgumentException('Weekly hours must be positive.');
        }

        $days = array_values(array_unique(array_map('intval', $studyDays)));
        sort($days);

        if ($days === [] || min($days) < 1 || max($days) > 7) {
            throw new InvalidArgumentException('Study days must be ISO weekdays 1-7.');
        }

        $this->studyDays = $days;
    }

    public function isStudyDay(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, $this->studyDays, true);
    }

    public function hoursPerStudyDay(): float
    {
        return $this->weeklyHours / count($this->studyDays);
    }

    /**
     * Capacity in whole minutes for the given date (0 on rest days).
     */
    public function minutesOn(CarbonInterface $date): int
    {
        return $this->isStudyDay($date) ? (int) round($this->hoursPerStudyDay() * 60) : 0;
    }
}
