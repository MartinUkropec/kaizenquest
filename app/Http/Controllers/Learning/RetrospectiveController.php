<?php

namespace App\Http\Controllers\Learning;

use App\Events\RetrospectiveSubmitted;
use App\Http\Controllers\Controller;
use App\Http\Presenters\CurriculumPresenter;
use App\Jobs\GenerateWeeklyReview;
use App\Models\Retrospective;
use App\Models\Task;
use App\Support\ActivityLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RetrospectiveController extends Controller
{
    public function index(ActivityLog $activity, CurriculumPresenter $presenter): Response
    {
        $weekStart = CarbonImmutable::today()->startOfWeek();
        $current = Retrospective::query()->whereDate('week_start', $weekStart)->first();

        return Inertia::render('retrospectives/Index', [
            'week' => [
                'start' => $weekStart->toDateString(),
                'end' => $weekStart->endOfWeek()->toDateString(),
                'logged_hours' => round($activity->minutesBetween($weekStart, CarbonImmutable::today()) / 60, 1),
                'completed' => Task::query()
                    ->where('status', 'done')
                    ->where('completed_at', '>=', $weekStart)
                    ->orderBy('completed_at')
                    ->pluck('title'),
            ],
            'current' => $current ? $this->present($current, $presenter) : null,
            'history' => Retrospective::query()
                ->whereDate('week_start', '<', $weekStart)
                ->orderByDesc('week_start')
                ->limit(26)
                ->get()
                ->map(fn (Retrospective $r) => $this->present($r, $presenter)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'went_well' => ['required', 'string', 'max:5000'],
            'went_badly' => ['required', 'string', 'max:5000'],
            'next_week' => ['required', 'string', 'max:5000'],
            'energy' => ['nullable', 'integer', 'between:1,5'],
        ], attributes: [
            'went_well' => 'čo išlo',
            'went_badly' => 'čo nešlo',
            'next_week' => 'plán na ďalší týždeň',
        ]);

        $weekStart = CarbonImmutable::today()->startOfWeek();

        // whereDate keeps the lookup portable: SQLite stores the date cast with a time part.
        $retrospective = Retrospective::query()->whereDate('week_start', $weekStart)->first()
            ?? new Retrospective(['week_start' => $weekStart]);
        $isNew = ! $retrospective->exists;
        $retrospective->fill($data)->save();

        RetrospectiveSubmitted::dispatch($retrospective, $isNew);

        if ($isNew) {
            GenerateWeeklyReview::dispatch($retrospective);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $isNew
            ? 'Retrospektíva uložená. AI zhodnotenie sa pripravuje.'
            : 'Retrospektíva uložená.']);

        return back();
    }

    public function review(Retrospective $retrospective): RedirectResponse
    {
        GenerateWeeklyReview::dispatch($retrospective);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'AI zhodnotenie sa pripravuje, o chvíľu obnov stránku.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Retrospective $r, CurriculumPresenter $presenter): array
    {
        return [
            'id' => $r->id,
            'week_start' => $r->week_start->toDateString(),
            'went_well' => $r->went_well,
            'went_badly' => $r->went_badly,
            'next_week' => $r->next_week,
            'energy' => $r->energy,
            'ai_feedback_html' => $presenter->markdown($r->ai_feedback),
            'ai_feedback_at' => $r->ai_feedback_at?->toIso8601String(),
        ];
    }
}
