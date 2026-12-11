<?php

namespace App\Support;

use App\Models\Retrospective;
use Carbon\CarbonImmutable;

/**
 * Retrospectives are written at the end of the ISO week; the reminder starts on Friday.
 */
final class RetrospectiveSchedule
{
    public const int REMINDER_FROM_WEEKDAY = 5; // Friday

    public function isDue(CarbonImmutable $today): bool
    {
        return $today->dayOfWeekIso >= self::REMINDER_FROM_WEEKDAY
            && ! Retrospective::query()->whereDate('week_start', $today->startOfWeek())->exists();
    }
}
