<?php

namespace App\Services\Ai;

use App\Models\Module;
use App\Models\Task;
use Illuminate\Support\Str;

/**
 * Renders a module, its tasks and the user's notes into compact prompt context.
 */
final class ModuleContext
{
    /** Keep prompts bounded; notes beyond this are truncated. */
    public const int MAX_NOTES_CHARS = 30_000;

    public function render(Module $module): string
    {
        $module->loadMissing(['phase', 'tasks']);

        $tasks = $module->tasks
            ->map(fn (Task $t) => "- [{$t->status->label()}] {$t->title} ({$t->type->label()}, {$t->estimated_hours} h)")
            ->implode("\n");

        return implode("\n\n", array_filter([
            "# Modul {$module->code}: {$module->title}",
            "Fáza: {$module->phase->title}",
            $module->goal ? "Cieľ: {$module->goal}" : null,
            $module->definition_of_done ? "Definition of done:\n{$module->definition_of_done}" : null,
            "Úlohy:\n{$tasks}",
            "## Moje poznámky\n".($this->notes($module) ?: '(zatiaľ žiadne)'),
        ]));
    }

    public function notes(Module $module): string
    {
        $module->loadMissing('tasks');

        $notes = $module->tasks
            ->filter(fn (Task $t) => filled($t->notes))
            ->map(fn (Task $t) => "### {$t->title}\n".trim((string) $t->notes))
            ->implode("\n\n");

        return Str::limit($notes, self::MAX_NOTES_CHARS, "\n…(skrátené)");
    }
}
