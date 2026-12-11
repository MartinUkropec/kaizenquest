<?php

use App\Domain\Activity\StreakCalculator;
use Carbon\CarbonImmutable;

/** Wednesday 2026-01-14 */
function streakToday(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-01-14');
}

it('is zero without any activity', function () {
    $streak = (new StreakCalculator)->calculate([], streakToday());

    expect($streak->current)->toBe(0)->and($streak->longest)->toBe(0);
});

it('counts consecutive days ending today', function () {
    $streak = (new StreakCalculator)->calculate(['2026-01-12', '2026-01-13', '2026-01-14'], streakToday());

    expect($streak->current)->toBe(3)->and($streak->activeToday)->toBeTrue();
});

it('does not break the streak while today is still in progress', function () {
    $streak = (new StreakCalculator)->calculate(['2026-01-12', '2026-01-13'], streakToday());

    expect($streak->current)->toBe(2)->and($streak->activeToday)->toBeFalse();
});

it('forgives one missed day per ISO week without counting it', function () {
    // Mon active, Tue missed (freeze), Wed active
    $streak = (new StreakCalculator)->calculate(['2026-01-12', '2026-01-14'], streakToday());

    expect($streak->current)->toBe(2)
        ->and($streak->frozenDays)->toBe(['2026-01-13'])
        ->and($streak->freezeAvailableThisWeek)->toBeFalse();
});

it('breaks the streak after a second missed day in the same week', function () {
    // Mon active, Tue + Wed missed, today Thursday active
    $streak = (new StreakCalculator)->calculate(['2026-01-12', '2026-01-15'], CarbonImmutable::parse('2026-01-15'));

    expect($streak->current)->toBe(1)->and($streak->longest)->toBe(1);
});

it('renews the freeze every ISO week', function () {
    $days = ['2026-01-02', '2026-01-03', /* Sun 4 missed */ '2026-01-05', /* Tue 6 missed */ '2026-01-07'];

    $streak = (new StreakCalculator)->calculate($days, CarbonImmutable::parse('2026-01-07'));

    expect($streak->current)->toBe(4)
        ->and($streak->frozenDays)->toBe(['2026-01-04', '2026-01-06']);
});

it('remembers the longest streak', function () {
    $days = ['2026-01-01', '2026-01-02', '2026-01-03', '2026-01-04', '2026-01-10', '2026-01-14'];

    $streak = (new StreakCalculator)->calculate($days, streakToday());

    expect($streak->longest)->toBe(4)->and($streak->current)->toBe(1);
});

it('ignores future dates', function () {
    $streak = (new StreakCalculator)->calculate(['2026-01-20'], streakToday());

    expect($streak->current)->toBe(0);
});
