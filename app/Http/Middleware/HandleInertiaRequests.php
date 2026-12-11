<?php

namespace App\Http\Middleware;

use App\Actions\Gamification\Gamification;
use App\Actions\Tasks\Timer;
use App\Models\ReviewItem;
use App\Support\RetrospectiveSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'timer' => fn () => $this->runningTimer($request),
            'gamification' => fn () => $request->user() ? app(Gamification::class)->level()->toArray() : null,
            'reviewsDue' => fn () => $request->user() ? ReviewItem::query()->due(CarbonImmutable::today())->count() : 0,
            'retroDue' => fn () => $request->user() !== null && app(RetrospectiveSchedule::class)->isDue(CarbonImmutable::today()),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The globally visible start/stop timer, if one is running.
     *
     * @return array{task_id: int, task_title: string, started_at: string}|null
     */
    private function runningTimer(Request $request): ?array
    {
        if ($request->user() === null) {
            return null;
        }

        $entry = app(Timer::class)->running();

        return $entry === null ? null : [
            'task_id' => $entry->task_id,
            'task_title' => $entry->task->title,
            'started_at' => $entry->started_at->toIso8601String(),
        ];
    }
}
