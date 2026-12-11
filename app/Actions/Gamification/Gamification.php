<?php

namespace App\Actions\Gamification;

use App\Domain\Gamification\Level;
use App\Domain\Gamification\LevelResolver;
use App\Models\XpEvent;
use App\Support\Celebrations;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes to the XP ledger and announces level-ups.
 */
final class Gamification
{
    public function __construct(
        private readonly LevelResolver $levels,
        private readonly Celebrations $celebrations,
    ) {}

    public function totalXp(): int
    {
        return (int) XpEvent::query()->sum('amount');
    }

    public function level(): Level
    {
        return $this->levels->resolve($this->totalXp());
    }

    public function award(int $amount, string $reason, ?Model $source = null): void
    {
        if ($amount === 0) {
            return;
        }

        $before = $this->level();

        XpEvent::query()->create([
            'amount' => $amount,
            'reason' => $reason,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'occurred_at' => now(),
        ]);

        if ($amount > 0) {
            $this->celebrations->add("+{$amount} XP", $reason);
        }

        $after = $this->level();

        if ($after->number > $before->number) {
            $this->celebrations->add("Level {$after->number}: {$after->title}", 'Nový kariérny krok. Len tak ďalej.');
        }
    }

    /**
     * Net XP currently credited for a given source (sum of awards and revocations).
     */
    public function netFor(Model $source): int
    {
        return (int) XpEvent::query()
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->sum('amount');
    }
}
