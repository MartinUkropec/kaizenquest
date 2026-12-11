<?php

use App\Domain\Gamification\Badge;
use App\Domain\Gamification\LevelResolver;
use App\Domain\Gamification\ProgressSnapshot;
use App\Domain\Gamification\XpRules;
use App\Enums\TaskType;

it('scales task XP by type and difficulty', function (TaskType $type, int $difficulty, int $xp) {
    expect((new XpRules)->forTask($type, $difficulty))->toBe($xp);
})->with([
    'easy learning' => [TaskType::Learn, 1, 20],
    'medium practice' => [TaskType::Practice, 2, 60],
    'hard project' => [TaskType::Project, 3, 200],
    'difficulty is clamped' => [TaskType::Learn, 9, 40],
]);

it('resolves career levels with progress to the next one', function () {
    $resolver = new LevelResolver;

    expect($resolver->resolve(0)->title)->toBe('Medior Laravel dev')
        ->and($resolver->resolve(599)->number)->toBe(1)
        ->and($resolver->resolve(600)->title)->toBe('AI-augmented dev')
        ->and($resolver->resolve(1_550)->progressPercent())->toBe(50)
        ->and($resolver->resolve(1_550)->nextTitle)->toBe('AI Integration Engineer');
});

it('caps the top level at 100 percent', function () {
    $top = (new LevelResolver)->resolve(50_000);

    expect($top->number)->toBe(count(LevelResolver::LEVELS))
        ->and($top->nextMinXp)->toBeNull()
        ->and($top->progressPercent())->toBe(100);
});

it('unlocks badges from a progress snapshot', function () {
    $snapshot = new ProgressSnapshot(
        completedTasks: 3,
        loggedHours: 52,
        longestStreak: 8,
        retrospectives: 1,
        completedModules: ['portfolio-invoice-pipeline'],
    );

    $earned = array_values(array_filter(Badge::cases(), fn (Badge $b) => $b->isEarned($snapshot)));

    expect($earned)->toBe([Badge::FirstStep, Badge::Hours50, Badge::Streak7, Badge::FirstLlmProject]);
});

it('never auto-unlocks manual badges', function () {
    $everything = new ProgressSnapshot(999, 9999, 999, 999, ['aws-saa-cost-exam'], ['phase-1-ai-integrations']);

    expect(Badge::FirstAiClient->isEarned($everything))->toBeFalse()
        ->and(Badge::FirstAiClient->isManual())->toBeTrue();
});
