<?php

namespace App\Support;

use Inertia\Inertia;

/**
 * Request-scoped collector of "you earned something" messages (level-ups, badges, XP),
 * flashed to the frontend as one list so several can be shown at once.
 */
final class Celebrations
{
    /** @var list<array{title: string, description: string}> */
    private array $items = [];

    public function add(string $title, string $description = ''): void
    {
        $this->items[] = ['title' => $title, 'description' => $description];

        Inertia::flash('celebrations', $this->items);
    }

    /**
     * @return list<array{title: string, description: string}>
     */
    public function all(): array
    {
        return $this->items;
    }
}
