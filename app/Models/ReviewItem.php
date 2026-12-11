<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $quiz_question_id
 * @property int $step
 * @property CarbonImmutable|null $due_on
 * @property CarbonImmutable|null $last_reviewed_at
 * @property CarbonImmutable|null $mastered_at
 * @property-read QuizQuestion $question
 */
#[Fillable(['quiz_question_id', 'step', 'due_on', 'last_reviewed_at', 'mastered_at'])]
class ReviewItem extends Model
{
    protected function casts(): array
    {
        return [
            'step' => 'integer',
            'due_on' => 'date',
            'last_reviewed_at' => 'datetime',
            'mastered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<QuizQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class, 'quiz_question_id');
    }

    /**
     * @param  Builder<ReviewItem>  $query
     */
    public function scopeDue(Builder $query, CarbonImmutable $today): void
    {
        $query->whereNull('mastered_at')->whereDate('due_on', '<=', $today);
    }
}
