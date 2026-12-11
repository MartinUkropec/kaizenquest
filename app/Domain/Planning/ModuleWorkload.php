<?php

namespace App\Domain\Planning;

use App\Enums\TaskStatus;
use App\Models\Module;

/**
 * Hours of work a module represents, adjusted for what the user already knows.
 *
 * Expects `tasks` to be loaded; remaining hours additionally use `logged_minutes` when present.
 */
final class ModuleWorkload
{
    public function plannedHours(Module $module): float
    {
        $hours = $module->tasks
            ->reject(fn ($task) => $task->status === TaskStatus::Skipped)
            ->sum(fn ($task) => $task->estimated_hours);

        return round((float) $hours * $this->unknownShare($module), 2);
    }

    public function remainingHours(Module $module): float
    {
        $hours = $module->tasks
            ->reject(fn ($task) => $task->status->isClosed())
            ->sum(fn ($task) => max(0.0, $task->estimated_hours - $task->loggedHours()));

        return round((float) $hours * $this->unknownShare($module), 2);
    }

    private function unknownShare(Module $module): float
    {
        return 1 - min(100, max(0, $module->known_percent)) / 100;
    }
}
