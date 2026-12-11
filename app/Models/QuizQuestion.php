<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $quiz_id
 * @property string $question
 * @property list<string> $options
 * @property int $correct_index
 * @property string $explanation
 * @property int|null $answered_index
 * @property CarbonImmutable|null $answered_at
 * @property-read Quiz $quiz
 * @property-read ReviewItem|null $reviewItem
 */
#[Fillable(['quiz_id', 'question', 'options', 'correct_index', 'explanation', 'answered_index', 'answered_at'])]
class QuizQuestion extends Model
{
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'correct_index' => 'integer',
            'answered_index' => 'integer',
            'answered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return HasOne<ReviewItem, $this>
     */
    public function reviewItem(): HasOne
    {
        return $this->hasOne(ReviewItem::class);
    }
}
