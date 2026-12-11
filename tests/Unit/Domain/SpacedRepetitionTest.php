<?php

use App\Domain\Learning\SpacedRepetition;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->sr = new SpacedRepetition;
    $this->today = CarbonImmutable::parse('2026-03-02');
});

it('brings a missed question back tomorrow', function () {
    expect($this->sr->start($this->today)['due_on']->toDateString())->toBe('2026-03-03');
});

it('walks through the 1/3/7/14 day ladder on correct answers', function () {
    $step = 0;
    $dues = [];

    for ($i = 0; $i < 3; $i++) {
        $next = $this->sr->schedule($step, true, $this->today);
        $step = $next['step'];
        $dues[] = $this->today->diffInDays($next['due_on']);
    }

    expect($dues)->toBe([3.0, 7.0, 14.0]);

    $final = $this->sr->schedule($step, true, $this->today);
    expect($final['mastered'])->toBeTrue()->and($final['due_on'])->toBeNull();
});

it('starts over after a wrong answer', function () {
    $next = $this->sr->schedule(2, false, $this->today);

    expect($next['step'])->toBe(0)
        ->and($next['due_on']->toDateString())->toBe('2026-03-03');
});
