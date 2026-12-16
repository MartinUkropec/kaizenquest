<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Enums\TaskType;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $module_id
 * @property string|null $slug
 * @property string $title
 * @property string|null $description
 * @property TaskType $type
 * @property int $difficulty
 * @property float $estimated_hours
 * @property TaskStatus $status
 * @property string|null $skip_reason
 * @property string|null $proof_url
 * @property string|null $notes
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $completed_at
 * @property int $position
 * @property bool $is_custom
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Module $module
 * @property-read Collection<int, TimeEntry> $timeEntries
 * @property-read int|null $logged_minutes
 */
#[Fillable([
    'module_id', 'slug', 'title', 'description', 'type', 'difficulty', 'estimated_hours',
    'status', 'skip_reason', 'proof_url', 'notes', 'started_at', 'completed_at', 'position', 'is_custom',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'not_started',
        'difficulty' => 2,
    ];

    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'status' => TaskStatus::class,
            'difficulty' => 'integer',
            'estimated_hours' => 'float',
            'is_custom' => 'boolean',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Module, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * @return HasMany<TimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class)->latest('started_at');
    }

    /**
     * Logged hours; relies on withSum('timeEntries as logged_minutes', 'minutes') when eager loaded.
     */
    public function loggedHours(): float
    {
        // MySQL returns SUM() as a decimal string, SQLite as an int.
        $minutes = (int) ($this->logged_minutes ?? $this->timeEntries()->sum('minutes'));

        return round($minutes / 60, 2);
    }
}
