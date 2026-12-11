<?php

namespace App\Listeners;

use App\Actions\Gamification\Gamification;
use App\Domain\Gamification\XpRules;
use App\Events\RetrospectiveSubmitted;

final class AwardRetrospectiveXp
{
    public function __construct(private readonly Gamification $gamification) {}

    public function handle(RetrospectiveSubmitted $event): void
    {
        // Editing an existing retrospective never pays out twice.
        if ($this->gamification->netFor($event->retrospective) > 0) {
            return;
        }

        $this->gamification->award(XpRules::RETROSPECTIVE, 'Týždenná retrospektíva', $event->retrospective);
    }
}
