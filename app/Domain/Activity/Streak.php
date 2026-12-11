<?php

namespace App\Domain\Activity;

final readonly class Streak
{
    /**
     * @param  list<string>  $frozenDays  Y-m-d days in the current streak protected by a weekly freeze
     */
    public function __construct(
        public int $current,
        public int $longest,
        public bool $activeToday,
        public bool $freezeAvailableThisWeek,
        public array $frozenDays,
    ) {}

    /**
     * @return array{current: int, longest: int, active_today: bool, freeze_available: bool, frozen_days: list<string>}
     */
    public function toArray(): array
    {
        return [
            'current' => $this->current,
            'longest' => $this->longest,
            'active_today' => $this->activeToday,
            'freeze_available' => $this->freezeAvailableThisWeek,
            'frozen_days' => $this->frozenDays,
        ];
    }
}
