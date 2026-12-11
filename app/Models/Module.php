<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ModuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * @property int $id
 * @property int $phase_id
 * @property string $slug
 * @property string|null $code
 * @property string $title
 * @property string|null $goal
 * @property string|null $definition_of_done
 * @property list<array{title: string, url: string}>|null $resources
 * @property bool $is_milestone
 * @property int $known_percent
 * @property CarbonImmutable|null $planned_start_on
 * @property CarbonImmutable|null $planned_end_on
 * @property int $position
 * @property bool $is_custom
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Phase $phase
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, TimeEntry> $timeEntries
 */
#[Fillable([
    'phase_id', 'slug', 'code', 'title', 'goal', 'definition_of_done', 'resources',
    'is_milestone', 'known_percent', 'planned_start_on', 'planned_end_on', 'position', 'is_custom',
])]
class Module extends Model
{
    /** @use HasFactory<ModuleFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'resources' => 'array',
            'is_milestone' => 'boolean',
            'is_custom' => 'boolean',
            'known_percent' => 'integer',
            'planned_start_on' => 'date',
            'planned_end_on' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Phase, $this>
     */
    public function phase(): BelongsTo
    {
        return $this->belongsTo(Phase::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('position');
    }

    /**
     * @return HasManyThrough<TimeEntry, Task, $this>
     */
    public function timeEntries(): HasManyThrough
    {
        return $this->hasManyThrough(TimeEntry::class, Task::class);
    }

    /**
     * Global curriculum order: phase position first, then module position.
     *
     * @param  Builder<Module>  $query
     */
    public function scopeInCurriculumOrder(Builder $query): void
    {
        $query->join('phases', 'phases.id', '=', 'modules.phase_id')
            ->orderBy('phases.position')
            ->orderBy('modules.position')
            ->select('modules.*');
    }
}
