<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\RetrospectiveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property CarbonImmutable $week_start
 * @property string $went_well
 * @property string $went_badly
 * @property string $next_week
 * @property int|null $energy
 * @property string|null $ai_feedback
 * @property CarbonImmutable|null $ai_feedback_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['week_start', 'went_well', 'went_badly', 'next_week', 'energy', 'ai_feedback', 'ai_feedback_at'])]
class Retrospective extends Model
{
    /** @use HasFactory<RetrospectiveFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'energy' => 'integer',
            'ai_feedback_at' => 'datetime',
        ];
    }
}
