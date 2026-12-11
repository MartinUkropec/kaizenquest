<?php

namespace App\Http\Presenters;

use App\Domain\Activity\StreakCalculator;
use App\Domain\Planning\ModuleWorkload;
use App\Domain\Planning\Projection;
use App\Domain\Planning\ScheduledSlot;
use App\Domain\Planning\Scheduler;
use App\Domain\Planning\TodayPicker;
use App\Domain\Progress\ProgressCalculator;
use App\Models\Module;
use App\Models\Phase;
use App\Models\Task;
use App\Models\User;
use App\Support\ActivityLog;
use App\Support\Curriculum;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Assembles every dashboard widget from the curriculum, time log and schedule.
 */
final class DashboardPresenter
{
    private const int HEATMAP_WEEKS = 53;

    public function __construct(
        private readonly Curriculum $curriculum,
        private readonly ActivityLog $activity,
        private readonly ProgressCalculator $progress,
        private readonly ModuleWorkload $workload,
        private readonly Scheduler $scheduler,
        private readonly Projection $projection,
        private readonly TodayPicker $todayPicker,
        private readonly StreakCalculator $streaks,
        private readonly CurriculumPresenter $curriculumPresenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(User $user, CarbonImmutable $today): array
    {
        $phases = $this->curriculum->phases();
        $modules = new Collection($phases->flatMap(fn (Phase $p) => $p->modules)->values()->all());
        $tasks = $modules->flatMap(fn (Module $m) => $m->tasks)->values();
        $capacity = $user->capacity();
        $start = CarbonImmutable::parse($user->start_date ?? $today);
        $projected = $this->projection->project($modules, $capacity, $today->max($start));
        $minutesPerDay = $this->activity->minutesPerDay();

        return [
            'overall' => $this->progress->forTasks($tasks)->toArray(),
            'phases' => $phases->map(fn (Phase $phase) => $this->phase($phase, $projected))->values()->all(),
            'today' => array_map(
                fn (Task $t) => [...$this->curriculumPresenter->taskSummary($t), 'module_title' => $t->module->title],
                $this->todayPicker->pick($tasks, $capacity->hoursPerStudyDay()),
            ),
            'isStudyDay' => $capacity->isStudyDay($today),
            'streak' => $this->streaks->calculate($this->activity->activeDays(), $today)->toArray(),
            'week' => $this->week($user, $today),
            'heatmap' => $this->heatmap($minutesPerDay, $today, (int) round($capacity->hoursPerStudyDay() * 60)),
            'pace' => $this->pace($modules, $minutesPerDay, $start, $today, $user),
            'milestone' => $this->nextMilestone($modules, $projected, $today),
        ];
    }

    /**
     * @param  array<int, ScheduledSlot>  $projected
     * @return array<string, mixed>
     */
    private function phase(Phase $phase, array $projected): array
    {
        $ends = $phase->modules->map(fn (Module $m) => $projected[$m->id]->end ?? null)->filter();

        return [
            ...$this->curriculumPresenter->phase($phase),
            'projected_end_on' => $ends->isEmpty() ? null : $ends->max()?->toDateString(),
        ];
    }

    /**
     * @return array{goal_hours: float, logged_hours: float, percent: int, week_start: string}
     */
    private function week(User $user, CarbonImmutable $today): array
    {
        $from = $today->startOfWeek();
        $logged = round($this->activity->minutesBetween($from, $today) / 60, 1);

        return [
            'goal_hours' => $user->weekly_hours,
            'logged_hours' => $logged,
            'percent' => (int) min(100, floor($logged / max(0.1, $user->weekly_hours) * 100)),
            'week_start' => $from->toDateString(),
        ];
    }

    /**
     * @param  array<string, int>  $minutesPerDay
     * @return array{days: list<array{date: string, minutes: int}>, target_minutes: int}
     */
    private function heatmap(array $minutesPerDay, CarbonImmutable $today, int $targetMinutes): array
    {
        $days = [];
        $from = $today->startOfWeek()->subWeeks(self::HEATMAP_WEEKS - 1);

        for ($day = $from; $day->lte($today); $day = $day->addDay()) {
            $key = $day->toDateString();
            $days[] = ['date' => $key, 'minutes' => $minutesPerDay[$key] ?? 0];
        }

        return ['days' => $days, 'target_minutes' => $targetMinutes];
    }

    /**
     * Cumulative planned vs. actual hours, sampled weekly from the start date.
     *
     * @param  Collection<int, Module>  $modules
     * @param  array<string, int>  $minutesPerDay
     * @return array<string, mixed>
     */
    private function pace(Collection $modules, array $minutesPerDay, CarbonImmutable $start, CarbonImmutable $today, User $user): array
    {
        $capacity = $user->capacity();
        $total = (float) $modules->sum(fn (Module $m) => $this->workload->plannedHours($m));
        $points = [];

        if ($start->lte($today)) {
            $cumulative = 0;
            $daily = $minutesPerDay;
            ksort($daily);

            for ($weekEnd = $start->endOfWeek()->startOfDay(); ; $weekEnd = $weekEnd->addWeek()) {
                $sampleDay = $weekEnd->min($today);
                $cumulative = array_sum(array_filter(
                    $daily,
                    fn (string $d) => $d >= $start->toDateString() && $d <= $sampleDay->toDateString(),
                    ARRAY_FILTER_USE_KEY,
                ));

                $points[] = [
                    'date' => $sampleDay->toDateString(),
                    'planned' => $this->scheduler->plannedHoursUntil($start, $sampleDay, $capacity, $total),
                    'actual' => round($cumulative / 60, 1),
                ];

                if ($sampleDay->eq($today)) {
                    break;
                }
            }
        }

        $last = $points === [] ? ['planned' => 0.0, 'actual' => 0.0] : $points[array_key_last($points)];
        $delta = round($last['actual'] - $last['planned'], 1);

        return [
            'points' => $points,
            'total_hours' => round($total, 1),
            'delta_hours' => $delta,
            // Express the gap in study days, which is more tangible than hours.
            'delta_days' => (int) round($delta / max(0.1, $capacity->hoursPerStudyDay())),
        ];
    }

    /**
     * @param  Collection<int, Module>  $modules
     * @param  array<int, ScheduledSlot>  $projected
     * @return array<string, mixed>|null
     */
    private function nextMilestone(Collection $modules, array $projected, CarbonImmutable $today): ?array
    {
        $module = $modules->first(
            fn (Module $m) => $m->is_milestone && $this->progress->forTasks($m->tasks)->percent() < 100,
        );

        if ($module === null) {
            return null;
        }

        $target = $module->planned_end_on ? CarbonImmutable::parse($module->planned_end_on) : null;
        $forecast = $projected[$module->id]->end ?? null;

        return [
            'slug' => $module->slug,
            'code' => $module->code,
            'title' => $module->title,
            'progress' => $this->progress->forTasks($module->tasks)->percent(),
            'planned_end_on' => $target?->toDateString(),
            'projected_end_on' => $forecast?->toDateString(),
            'days_left' => $target ? (int) $today->diffInDays($target, false) : null,
            'slip_days' => $target && $forecast ? (int) $target->diffInDays($forecast, false) : null,
        ];
    }
}
