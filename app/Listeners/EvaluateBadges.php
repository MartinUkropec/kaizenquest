<?php

namespace App\Listeners;

use App\Actions\Gamification\AwardBadges;
use App\Events\RetrospectiveSubmitted;
use App\Events\TaskCompleted;
use App\Events\TimeLogged;

final class EvaluateBadges
{
    public function __construct(private readonly AwardBadges $awardBadges) {}

    public function handle(TaskCompleted|TimeLogged|RetrospectiveSubmitted $event): void
    {
        $this->awardBadges->handle();
    }
}
