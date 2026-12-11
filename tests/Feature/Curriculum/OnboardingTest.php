<?php

use App\Models\Module;
use App\Models\Task;
use App\Models\User;

it('redirects users who have not onboarded yet', function () {
    $this->actingAs(User::factory()->notOnboarded()->create())
        ->get(route('roadmap'))
        ->assertRedirect(route('onboarding.show'));
});

it('shows the onboarding wizard with modules', function () {
    Module::factory()->count(2)->create();

    $this->actingAs(User::factory()->notOnboarded()->create())
        ->get(route('onboarding.show'))
        ->assertInertia(fn ($page) => $page
            ->component('onboarding/Show')
            ->where('isFirstRun', true)
            ->has('modules', 2));
});

it('stores capacity, prior knowledge and builds the schedule', function () {
    $user = User::factory()->notOnboarded()->create();
    $first = Module::factory()->create(['position' => 1]);
    $second = Module::factory()->create(['phase_id' => $first->phase_id, 'position' => 2]);
    Task::factory()->for($first)->create(['estimated_hours' => 4]);
    Task::factory()->for($second)->create(['estimated_hours' => 4]);

    $this->actingAs($user)->post(route('onboarding.store'), [
        'weekly_hours' => 4,
        'study_days' => [1, 3],          // Mon + Wed, 2 h each
        'start_date' => '2026-01-05',    // Monday
        'known' => [$first->id => 50],
    ])->assertRedirect(route('dashboard'));

    expect($user->fresh()->isOnboarded())->toBeTrue()
        ->and($first->fresh()->known_percent)->toBe(50)
        // first: 4 h * 50 % = 2 h => Monday only
        ->and($first->fresh()->planned_end_on->toDateString())->toBe('2026-01-05')
        // second: 4 h => Wednesday + next Monday
        ->and($second->fresh()->planned_start_on->toDateString())->toBe('2026-01-07')
        ->and($second->fresh()->planned_end_on->toDateString())->toBe('2026-01-12');
});

it('validates the onboarding input', function () {
    $this->actingAs(User::factory()->notOnboarded()->create())
        ->post(route('onboarding.store'), ['weekly_hours' => 0, 'study_days' => [9]])
        ->assertSessionHasErrors(['weekly_hours', 'study_days.0', 'start_date']);
});

it('allows only a single registered account', function () {
    User::factory()->create();

    $this->get(route('register'))->assertNotFound();
    $this->post(route('register.store'), [
        'name' => 'Second',
        'email' => 'second@example.com',
        'password' => 'password-123-ABC',
        'password_confirmation' => 'password-123-ABC',
    ])->assertForbidden();
});
