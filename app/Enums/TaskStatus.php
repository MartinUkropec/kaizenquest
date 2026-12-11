<?php

namespace App\Enums;

enum TaskStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Nezačaté',
            self::InProgress => 'Rozpracované',
            self::Done => 'Hotové',
            self::Skipped => 'Preskočené',
        };
    }

    /**
     * Closed tasks no longer need any work and are excluded from scheduling.
     */
    public function isClosed(): bool
    {
        return $this === self::Done || $this === self::Skipped;
    }
}
