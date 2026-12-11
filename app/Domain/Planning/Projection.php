<?php

namespace App\Domain\Planning;

use App\Models\Module;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Live forecast: lays the *remaining* work from today onwards, so it reacts to actual pace,
 * unlike the baseline plan stored on modules at onboarding time.
 */
final class Projection
{
    public function __construct(
        private readonly Scheduler $scheduler,
        private readonly ModuleWorkload $workload,
    ) {}

    /**
     * @param  Collection<int, Module>  $modules  in curriculum order, with tasks + logged minutes
     * @return array<int, ScheduledSlot> module id => projected slot
     */
    public function project(Collection $modules, Capacity $capacity, CarbonImmutable $from): array
    {
        $hours = $modules->mapWithKeys(fn (Module $m) => [$m->id => $this->workload->remainingHours($m)])->all();

        return $this->scheduler->schedule($hours, $from, $capacity);
    }
}
