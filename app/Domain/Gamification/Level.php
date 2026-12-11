<?php

namespace App\Domain\Gamification;

final readonly class Level
{
    public function __construct(
        public int $number,
        public string $title,
        public int $minXp,
        public ?int $nextMinXp,
        public ?string $nextTitle,
        public int $xp,
    ) {}

    public function progressPercent(): int
    {
        if ($this->nextMinXp === null) {
            return 100;
        }

        return (int) floor(($this->xp - $this->minXp) / ($this->nextMinXp - $this->minXp) * 100);
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'title' => $this->title,
            'xp' => $this->xp,
            'min_xp' => $this->minXp,
            'next_min_xp' => $this->nextMinXp,
            'next_title' => $this->nextTitle,
            'progress' => $this->progressPercent(),
        ];
    }
}
