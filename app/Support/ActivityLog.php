<?php

namespace App\Support;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TimeEntry;
use Carbon\CarbonImmutable;

/**
 * Daily activity aggregated in PHP (data volume is one person's study log), which keeps
 * the queries portable across MySQL and SQLite.
 */
final class ActivityLog
{
    /** Minimum logged minutes for a day to count towards the streak. */
    public const int ACTIVE_DAY_MINUTES = 15;

    /**
     * @return array<string, int> Y-m-d => logged minutes
     */
    public function minutesPerDay(?CarbonImmutable $from = null, ?CarbonImmutable $until = null): array
    {
        $days = [];

        TimeEntry::query()
            ->finished()
            ->when($from, fn ($q) => $q->where('started_at', '>=', $from->startOfDay()))
            ->when($until, fn ($q) => $q->where('started_at', '<=', $until->endOfDay()))
            ->orderBy('started_at')
            ->get(['started_at', 'minutes'])
            ->each(function (TimeEntry $entry) use (&$days) {
                $key = $entry->started_at->toDateString();
                $days[$key] = ($days[$key] ?? 0) + $entry->minutes;
            });

        return $days;
    }

    /**
     * Days that count for the streak: enough logged time, or a completed task.
     *
     * @return list<string>
     */
    public function activeDays(): array
    {
        $days = array_keys(array_filter(
            $this->minutesPerDay(),
            fn (int $minutes) => $minutes >= self::ACTIVE_DAY_MINUTES,
        ));

        $completions = Task::query()
            ->where('status', TaskStatus::Done)
            ->whereNotNull('completed_at')
            ->pluck('completed_at')
            ->map(fn ($date) => CarbonImmutable::parse($date)->toDateString())
            ->all();

        $all = array_values(array_unique([...$days, ...$completions]));
        sort($all);

        return $all;
    }

    public function minutesBetween(CarbonImmutable $from, CarbonImmutable $until): int
    {
        return (int) TimeEntry::query()
            ->finished()
            ->whereBetween('started_at', [$from->startOfDay(), $until->endOfDay()])
            ->sum('minutes');
    }
}
