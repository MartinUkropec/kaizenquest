<?php

namespace App\Support;

use App\Models\Module;
use App\Models\Phase;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read-side queries over the curriculum in its canonical order.
 */
final class Curriculum
{
    /**
     * @return Collection<int, Phase>
     */
    public function phases(): Collection
    {
        return Phase::query()
            ->orderBy('position')
            ->with(['modules.tasks' => fn ($q) => $q->withSum('timeEntries as logged_minutes', 'minutes')])
            ->get();
    }

    /**
     * @return Collection<int, Module>
     */
    public function modules(): Collection
    {
        return $this->phases()->flatMap(fn (Phase $phase) => $phase->modules)->values()->pipe(
            fn ($items) => new Collection($items->all()),
        );
    }

    /**
     * @return Collection<int, Task>
     */
    public function tasks(): Collection
    {
        return new Collection($this->modules()->flatMap(fn (Module $module) => $module->tasks)->values()->all());
    }
}
