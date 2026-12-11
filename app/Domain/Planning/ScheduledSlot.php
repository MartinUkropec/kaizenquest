<?php

namespace App\Domain\Planning;

use Carbon\CarbonImmutable;

final readonly class ScheduledSlot
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public float $hours,
    ) {}
}
