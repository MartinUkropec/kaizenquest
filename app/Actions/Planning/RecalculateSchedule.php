<?php

namespace App\Actions\Planning;

use App\Domain\Planning\ModuleWorkload;
use App\Domain\Planning\Scheduler;
use App\Models\Module;
use App\Models\User;
use App\Support\Curriculum;
use Carbon\CarbonImmutable;

/**
 * Rebuilds the baseline plan (planned start/end per module) from the user's start date and capacity.
 */
final class RecalculateSchedule
{
    public function __construct(
        private readonly Curriculum $curriculum,
        private readonly Scheduler $scheduler,
        private readonly ModuleWorkload $workload,
    ) {}

    public function handle(User $user): void
    {
        $modules = $this->curriculum->modules();
        $from = CarbonImmutable::parse($user->start_date ?? now());

        $hours = $modules->mapWithKeys(fn (Module $m) => [$m->id => $this->workload->plannedHours($m)])->all();
        $slots = $this->scheduler->schedule($hours, $from, $user->capacity());

        foreach ($modules as $module) {
            $slot = $slots[$module->id];
            $module->forceFill([
                'planned_start_on' => $slot->start->toDateString(),
                'planned_end_on' => $slot->end->toDateString(),
            ])->saveQuietly();
        }
    }
}
