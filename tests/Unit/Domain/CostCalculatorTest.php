<?php

use App\Domain\Llm\CostCalculator;
use App\Domain\Llm\LlmResponse;

it('prices input, output, cache reads and cache writes per million tokens', function () {
    $calc = new CostCalculator(['m' => ['input' => 4.0, 'output' => 20.0, 'cache_read' => 0.2]]);

    $cost = $calc->cost(new LlmResponse('', 'm', 'end_turn', 1_000_000, 100_000, 500_000, 200_000));

    // 4 + 2 + 0.1 + (0.2M x 4 x 1.25 = 1.0)
    expect($cost)->toBe(7.1);
});

it('costs nothing for an unknown model instead of failing', function () {
    expect((new CostCalculator([]))->cost(new LlmResponse('', 'x', null, 10, 10)))->toBe(0.0);
});
