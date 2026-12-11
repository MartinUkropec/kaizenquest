<?php

use App\Enums\TaskStatus;
use App\Models\Module;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;

it('redirects guests to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('renders the dashboard for an empty curriculum', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard')->where('overall.percent', 0));
});

it('aggregates progress, streak, weekly goal and pace', function () {
    $this->travelTo('2026-01-14 18:00'); // Wednesday

    $user = User::factory()->create([
        'weekly_hours' => 10,
        'study_days' => [1, 2, 3, 4, 5],
        'start_date' => '2026-01-12',
    ]);

    $milestone = Module::factory()->create(['is_milestone' => true, 'position' => 1, 'planned_end_on' => '2026-01-20']);
    Task::factory()->for($milestone)->status(TaskStatus::Done)->create(['estimated_hours' => 6, 'position' => 1]);
    $next = Task::factory()->for($milestone)->create(['estimated_hours' => 4, 'position' => 2]);

    foreach (['2026-01-12', '2026-01-13', '2026-01-14'] as $day) {
        TimeEntry::factory()->for($next)->create([
            'started_at' => "{$day} 09:00",
            'ended_at' => "{$day} 10:00",
            'minutes' => 60,
        ]);
    }

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('overall.percent', 60)
            ->where('streak.current', 3)
            ->where('week.logged_hours', 3)
            ->where('week.goal_hours', 10)
            // Planned by Wednesday: 3 study days * 2 h = 6 h; actual 3 h => 3 h (1.5 study days) behind.
            ->where('pace.delta_hours', -3)
            ->where('pace.delta_days', -2)
            ->where('today.0.id', $next->id)
            ->where('milestone.title', $milestone->title)
            ->where('milestone.days_left', 6)
            ->has('heatmap.days', 53 * 7 - 4));
});
