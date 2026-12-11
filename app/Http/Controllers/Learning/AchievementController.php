<?php

namespace App\Http\Controllers\Learning;

use App\Actions\Gamification\AwardBadges;
use App\Actions\Gamification\Gamification;
use App\Domain\Gamification\Badge;
use App\Domain\Gamification\LevelResolver;
use App\Http\Controllers\Controller;
use App\Models\EarnedBadge;
use App\Models\XpEvent;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AchievementController extends Controller
{
    public function index(Gamification $gamification): Response
    {
        $earned = EarnedBadge::query()->pluck('earned_at', 'badge_key');

        return Inertia::render('achievements/Index', [
            'level' => $gamification->level()->toArray(),
            'levels' => array_map(
                fn (array $l, int $i) => ['number' => $i + 1, 'min_xp' => $l[0], 'title' => $l[1]],
                LevelResolver::LEVELS,
                array_keys(LevelResolver::LEVELS),
            ),
            'badges' => array_map(fn (Badge $b) => [
                'key' => $b->value,
                'title' => $b->title(),
                'description' => $b->description(),
                'manual' => $b->isManual(),
                'earned_at' => isset($earned[$b->value]) ? (string) $earned[$b->value] : null,
            ], Badge::cases()),
            'history' => XpEvent::query()
                ->latest('occurred_at')
                ->latest('id')
                ->limit(30)
                ->get(['id', 'amount', 'reason', 'occurred_at'])
                ->map(fn (XpEvent $e) => [
                    'id' => $e->id,
                    'amount' => $e->amount,
                    'reason' => $e->reason,
                    'occurred_at' => $e->occurred_at->toIso8601String(),
                ]),
        ]);
    }

    /**
     * Manual badges cover milestones the app cannot observe (a paying client, a job offer).
     */
    public function claim(Badge $badge, AwardBadges $awardBadges): RedirectResponse
    {
        abort_unless($badge->isManual(), 403, 'Tento odznak sa udeľuje automaticky.');

        $awardBadges->grant($badge);

        return back();
    }
}
