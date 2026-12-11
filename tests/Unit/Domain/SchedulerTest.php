<?php

use App\Domain\Planning\Capacity;
use App\Domain\Planning\Scheduler;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->scheduler = new Scheduler;
    // 10 h/week on Mon-Fri = 2 h per study day.
    $this->capacity = new Capacity(10, [1, 2, 3, 4, 5]);
    $this->monday = CarbonImmutable::parse('2026-01-05');
});

it('lays modules sequentially onto study days', function () {
    $slots = $this->scheduler->schedule(['a' => 4, 'b' => 6], $this->monday, $this->capacity);

    expect($slots['a']->start->toDateString())->toBe('2026-01-05')
        ->and($slots['a']->end->toDateString())->toBe('2026-01-06')
        ->and($slots['b']->start->toDateString())->toBe('2026-01-07')
        ->and($slots['b']->end->toDateString())->toBe('2026-01-09');
});

it('skips rest days and splits a module across a weekend', function () {
    $slots = $this->scheduler->schedule(['a' => 9, 'b' => 3], $this->monday, $this->capacity);

    // a: Mon-Fri (10 h capacity, uses 9), b: 1 h left on Friday + 2 h on next Monday.
    expect($slots['a']->end->toDateString())->toBe('2026-01-09')
        ->and($slots['b']->start->toDateString())->toBe('2026-01-09')
        ->and($slots['b']->end->toDateString())->toBe('2026-01-12');
});

it('starts on the first study day when the start date is a rest day', function () {
    $saturday = CarbonImmutable::parse('2026-01-10');

    $slots = $this->scheduler->schedule(['a' => 1], $saturday, $this->capacity);

    expect($slots['a']->start->toDateString())->toBe('2026-01-12');
});

it('gives zero-hour modules an empty slot without consuming capacity', function () {
    $slots = $this->scheduler->schedule(['known' => 0, 'next' => 2], $this->monday, $this->capacity);

    expect($slots['known']->hours)->toBe(0.0)
        ->and($slots['next']->start->toDateString())->toBe('2026-01-05')
        ->and($slots['next']->end->toDateString())->toBe('2026-01-05');
});

it('computes planned cumulative hours capped at the total', function () {
    $friday = CarbonImmutable::parse('2026-01-09');
    $nextMonday = CarbonImmutable::parse('2026-01-12');

    expect($this->scheduler->plannedHoursUntil($this->monday, $friday, $this->capacity, 100))->toBe(10.0)
        ->and($this->scheduler->plannedHoursUntil($this->monday, $nextMonday, $this->capacity, 100))->toBe(12.0)
        ->and($this->scheduler->plannedHoursUntil($this->monday, $nextMonday, $this->capacity, 5))->toBe(5.0)
        ->and($this->scheduler->plannedHoursUntil($this->monday, $this->monday->subDay(), $this->capacity, 5))->toBe(0.0);
});

it('rejects invalid capacity', function (float $hours, array $days) {
    new Capacity($hours, $days);
})->throws(InvalidArgumentException::class)->with([
    'zero hours' => [0, [1]],
    'no days' => [5, []],
    'invalid weekday' => [5, [8]],
]);
