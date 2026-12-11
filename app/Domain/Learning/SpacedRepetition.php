<?php

namespace App\Domain\Learning;

use Carbon\CarbonImmutable;

/**
 * Leitner-style schedule for questions answered wrong: they come back after 1, 3, 7 and
 * 14 days. A correct answer moves to the next interval; a wrong one starts over.
 * After a correct answer at the last interval the question is mastered.
 */
final class SpacedRepetition
{
    /** @var list<int> days until the next review, indexed by step */
    public const array INTERVALS = [1, 3, 7, 14];

    /**
     * @return array{step: int, due_on: CarbonImmutable|null, mastered: bool}
     */
    public function schedule(int $step, bool $correct, CarbonImmutable $today): array
    {
        if (! $correct) {
            return $this->start($today);
        }

        $next = $step + 1;

        if ($next >= count(self::INTERVALS)) {
            return ['step' => $step, 'due_on' => null, 'mastered' => true];
        }

        return ['step' => $next, 'due_on' => $today->addDays(self::INTERVALS[$next]), 'mastered' => false];
    }

    /**
     * Schedule for a question that was just answered wrong.
     *
     * @return array{step: int, due_on: CarbonImmutable, mastered: false}
     */
    public function start(CarbonImmutable $today): array
    {
        return ['step' => 0, 'due_on' => $today->addDays(self::INTERVALS[0]), 'mastered' => false];
    }
}
