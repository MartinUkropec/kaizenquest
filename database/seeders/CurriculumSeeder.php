<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Phase;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Yaml\Yaml;
use UnexpectedValueException;

/**
 * Loads the learning plan from database/curriculum/*.yaml.
 *
 * Idempotent: rows are matched by slug and only curriculum content is updated, so the user's
 * progress (status, notes, proofs, logged time, custom ordering) survives re-seeding.
 */
class CurriculumSeeder extends Seeder
{
    public function __construct(private ?string $directory = null) {}

    public function run(): void
    {
        $directory = $this->directory ?? database_path('curriculum');
        $files = glob($directory.'/phase-*.yaml') ?: [];
        sort($files, SORT_NATURAL);

        DB::transaction(function () use ($files) {
            foreach ($files as $index => $file) {
                $this->seedPhase((array) Yaml::parseFile($file), $index + 1, basename($file));
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedPhase(array $data, int $position, string $file): void
    {
        $phaseData = $this->requireArray($data, 'phase', $file);

        $phase = Phase::query()->updateOrCreate(
            ['slug' => $this->requireString($phaseData, 'slug', $file)],
            [
                'title' => $this->requireString($phaseData, 'title', $file),
                'description' => $phaseData['description'] ?? null,
                'month_from' => (int) ($phaseData['month_from'] ?? 0),
                'month_to' => (int) ($phaseData['month_to'] ?? 0),
                'position' => $position,
            ],
        );

        foreach (array_values($this->requireArray($data, 'modules', $file)) as $moduleIndex => $moduleData) {
            $this->seedModule($phase, (array) $moduleData, $moduleIndex + 1, $file);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedModule(Phase $phase, array $data, int $position, string $file): void
    {
        $module = Module::query()->firstOrNew(['slug' => $this->requireString($data, 'slug', $file)]);

        $module->fill([
            'phase_id' => $phase->id,
            'code' => isset($data['code']) ? (string) $data['code'] : null,
            'title' => $this->requireString($data, 'title', $file),
            'goal' => $data['goal'] ?? null,
            'definition_of_done' => isset($data['definition_of_done']) ? trim((string) $data['definition_of_done']) : null,
            'resources' => array_values(array_map(
                fn ($r) => ['title' => (string) $r['title'], 'url' => (string) $r['url']],
                (array) ($data['resources'] ?? []),
            )),
            'is_milestone' => (bool) ($data['milestone'] ?? false),
        ]);

        if (! $module->exists) {
            $module->position = $position;
        }

        $module->save();

        foreach (array_values((array) ($data['tasks'] ?? [])) as $taskIndex => $taskData) {
            $this->seedTask($module, (array) $taskData, $taskIndex + 1, $file);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedTask(Module $module, array $data, int $position, string $file): void
    {
        $task = Task::query()->firstOrNew(['slug' => $this->requireString($data, 'slug', $file)]);

        $task->fill([
            'module_id' => $module->id,
            'title' => $this->requireString($data, 'title', $file),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'type' => $this->requireString($data, 'type', $file),
            'difficulty' => max(1, min(3, (int) ($data['difficulty'] ?? 2))),
            'estimated_hours' => (float) ($data['hours'] ?? 1),
        ]);

        if (! $task->exists) {
            $task->position = $position;
        }

        $task->save();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function requireArray(array $data, string $key, string $file): array
    {
        if (! isset($data[$key]) || ! is_array($data[$key])) {
            throw new UnexpectedValueException("{$file}: missing array key [{$key}].");
        }

        return $data[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function requireString(array $data, string $key, string $file): string
    {
        if (! isset($data[$key]) || ! is_scalar($data[$key]) || trim((string) $data[$key]) === '') {
            throw new UnexpectedValueException("{$file}: missing string key [{$key}].");
        }

        return (string) $data[$key];
    }
}
