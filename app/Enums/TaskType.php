<?php

namespace App\Enums;

enum TaskType: string
{
    case Learn = 'learn';
    case Practice = 'practice';
    case Project = 'project';

    public function label(): string
    {
        return match ($this) {
            self::Learn => 'Učenie',
            self::Practice => 'Prax',
            self::Project => 'Projekt',
        };
    }

    /**
     * Project tasks must have a proof link (repo, commit, demo) before they can be completed.
     */
    public function requiresProof(): bool
    {
        return $this === self::Project;
    }
}
