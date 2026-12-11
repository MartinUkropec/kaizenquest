<?php

namespace App\Domain\Progress;

/**
 * Hour-weighted progress snapshot. Skipped tasks are excluded from the total.
 */
final readonly class Progress
{
    public function __construct(
        public float $doneHours,
        public float $totalHours,
        public int $doneCount,
        public int $totalCount,
    ) {}

    public function percent(): int
    {
        if ($this->totalHours <= 0.0) {
            return $this->totalCount > 0 && $this->doneCount === $this->totalCount ? 100 : 0;
        }

        return (int) floor(($this->doneHours / $this->totalHours) * 100);
    }

    /**
     * @return array{done_hours: float, total_hours: float, done_count: int, total_count: int, percent: int}
     */
    public function toArray(): array
    {
        return [
            'done_hours' => round($this->doneHours, 1),
            'total_hours' => round($this->totalHours, 1),
            'done_count' => $this->doneCount,
            'total_count' => $this->totalCount,
            'percent' => $this->percent(),
        ];
    }
}
