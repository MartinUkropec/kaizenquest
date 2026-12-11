<?php

use App\Http\Controllers\Ai\LlmUsageController;
use App\Http\Controllers\Ai\QuizController;
use App\Http\Controllers\Ai\ReviewController;
use App\Http\Controllers\Ai\TutorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Learning\AchievementController;
use App\Http\Controllers\Learning\ModuleController;
use App\Http\Controllers\Learning\OnboardingController;
use App\Http\Controllers\Learning\RetrospectiveController;
use App\Http\Controllers\Learning\RoadmapController;
use App\Http\Controllers\Learning\TaskController;
use App\Http\Controllers\Learning\TimeEntryController;
use App\Http\Middleware\EnsureOnboarded;
use Illuminate\Support\Facades\Route;

// Single-user app: no marketing page, `/` goes straight to the dashboard (or login).
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified', EnsureOnboarded::class])->group(function () {
    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('roadmap', RoadmapController::class)->name('roadmap');

    Route::post('modules', [ModuleController::class, 'store'])->name('modules.store');
    Route::get('modules/{module}', [ModuleController::class, 'show'])->name('modules.show');
    Route::patch('modules/{module}', [ModuleController::class, 'update'])->name('modules.update');
    Route::delete('modules/{module}', [ModuleController::class, 'destroy'])->name('modules.destroy');
    Route::put('phases/{phase}/module-order', [ModuleController::class, 'reorder'])->name('modules.reorder');

    Route::post('modules/{module}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('modules/{module}/task-order', [TaskController::class, 'reorder'])->name('tasks.reorder');
    Route::get('tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::patch('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::put('tasks/{task}/status', [TaskController::class, 'status'])->name('tasks.status');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::post('tasks/{task}/time-entries', [TimeEntryController::class, 'store'])->name('time-entries.store');
    Route::delete('time-entries/{timeEntry}', [TimeEntryController::class, 'destroy'])->name('time-entries.destroy');
    Route::post('tasks/{task}/timer', [TimeEntryController::class, 'start'])->name('timer.start');
    Route::delete('timer', [TimeEntryController::class, 'stop'])->name('timer.stop');

    Route::get('retrospectives', [RetrospectiveController::class, 'index'])->name('retrospectives.index');
    Route::put('retrospectives/current', [RetrospectiveController::class, 'store'])->name('retrospectives.store');

    Route::get('achievements', [AchievementController::class, 'index'])->name('achievements.index');
    Route::post('achievements/{badge}/claim', [AchievementController::class, 'claim'])->name('achievements.claim');
    Route::post('retrospectives/{retrospective}/ai-review', [RetrospectiveController::class, 'review'])
        ->middleware('throttle:5,60')->name('retrospectives.review');

    // AI features
    Route::post('modules/{module}/tutor', [TutorController::class, 'ask'])->middleware('throttle:30,1')->name('tutor.ask');
    Route::delete('modules/{module}/tutor', [TutorController::class, 'clear'])->name('tutor.clear');
    Route::post('modules/{module}/quizzes', [QuizController::class, 'store'])->middleware('throttle:10,60')->name('quizzes.store');
    Route::put('quiz-questions/{question}', [QuizController::class, 'answer'])->name('quizzes.answer');
    Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::put('reviews/{reviewItem}', [ReviewController::class, 'answer'])->name('reviews.answer');
    Route::get('ai-usage', LlmUsageController::class)->name('ai-usage');
});

require __DIR__.'/settings.php';
