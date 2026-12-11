<?php

namespace App\Http\Controllers\Learning;

use App\Actions\Planning\RecalculateSchedule;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * First-run setup (and later re-planning): capacity, study days, start date and prior knowledge.
 */
class OnboardingController extends Controller
{
    public function show(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('onboarding/Show', [
            'settings' => [
                'weekly_hours' => $user->weekly_hours,
                'study_days' => $user->study_days ?? [1, 2, 3, 4, 5],
                'start_date' => ($user->start_date ?? now())->toDateString(),
            ],
            'isFirstRun' => ! $user->isOnboarded(),
            'modules' => Module::query()->inCurriculumOrder()->get(['modules.id', 'modules.code', 'modules.title', 'modules.known_percent'])
                ->map(fn (Module $m) => [
                    'id' => $m->id,
                    'code' => $m->code,
                    'title' => $m->title,
                    'known_percent' => $m->known_percent,
                ]),
        ]);
    }

    public function store(Request $request, RecalculateSchedule $recalculate): RedirectResponse
    {
        $data = $request->validate([
            'weekly_hours' => ['required', 'numeric', 'min:1', 'max:80'],
            'study_days' => ['required', 'array', 'min:1'],
            'study_days.*' => ['integer', 'between:1,7', 'distinct'],
            'start_date' => ['required', 'date'],
            'known' => ['array'],
            'known.*' => ['integer', 'between:0,100'],
        ], attributes: [
            'weekly_hours' => 'hodiny týždenne',
            'study_days' => 'študijné dni',
            'start_date' => 'dátum štartu',
        ]);

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($user, $data, $recalculate) {
            $user->forceFill([
                'weekly_hours' => $data['weekly_hours'],
                'study_days' => array_map('intval', $data['study_days']),
                'start_date' => $data['start_date'],
                'onboarded_at' => $user->onboarded_at ?? now(),
            ])->save();

            foreach ($data['known'] ?? [] as $moduleId => $percent) {
                Module::query()->whereKey($moduleId)->update(['known_percent' => $percent]);
            }

            $recalculate->handle($user);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Harmonogram prepočítaný.']);

        return to_route('dashboard');
    }
}
