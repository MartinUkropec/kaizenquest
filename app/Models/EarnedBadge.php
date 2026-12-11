<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $badge_key
 * @property CarbonImmutable $earned_at
 */
#[Fillable(['badge_key', 'earned_at'])]
class EarnedBadge extends Model
{
    protected function casts(): array
    {
        return ['earned_at' => 'datetime'];
    }
}
