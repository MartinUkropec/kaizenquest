<?php

namespace Database\Seeders;

use App\Actions\Planning\RecalculateSchedule;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local demo data for screenshots and manual testing:
 * ~10 weeks of realistic study history on top of the real curriculum.
 *
 * Login: demo@kaizenquest.test / password  (never run in production)
 */
class DemoSeeder extends Seeder
{
    public function run(RecalculateSchedule $recalculate): void
    {
        if (app()->isProduction()) {
            $this->command->error('DemoSeeder is disabled in production.');

            return;
        }

        $this->call(CurriculumSeeder::class);
        mt_srand(42); // deterministic history

        $today = CarbonImmutable::today();
        $start = $today->subWeeks(10)->startOfWeek();

        $user = User::query()->updateOrCreate(['email' => 'demo@kaizenquest.test'], [
            'name' => 'Martin',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'weekly_hours' => 10,
            'study_days' => [1, 2, 3, 4, 6],
            'start_date' => $start->toDateString(),
            'onboarded_at' => $start,
        ]);

        $tasks = Task::query()
            ->join('modules', 'modules.id', '=', 'tasks.module_id')
            ->join('phases', 'phases.id', '=', 'modules.phase_id')
            ->orderBy('phases.position')->orderBy('modules.position')->orderBy('tasks.position')
            ->select('tasks.*')
            ->get();

        $index = 0;
        $leftOnTask = 0;

        for ($day = $start; $day->lt($today); $day = $day->addDay()) {
            // Mostly study days, occasional misses and a few bonus weekend sessions.
            $isStudyDay = in_array($day->dayOfWeekIso, $user->study_days ?? [], true);
            if (mt_rand(1, 100) > ($isStudyDay ? 82 : 12)) {
                continue;
            }

            $task = $tasks[$index] ?? null;
            if ($task === null) {
                break;
            }

            if ($leftOnTask <= 0) {
                $leftOnTask = (int) round($task->estimated_hours * 60 * mt_rand(80, 130) / 100);
            }

            $minutes = min($leftOnTask, mt_rand(45, 150));
            $leftOnTask -= $minutes;
            $startedAt = $day->setTime(mt_rand(17, 20), mt_rand(0, 59));

            $task->timeEntries()->create([
                'started_at' => $startedAt,
                'ended_at' => $startedAt->addMinutes($minutes),
                'minutes' => $minutes,
            ]);

            $task->forceFill(['status' => TaskStatus::InProgress, 'started_at' => $task->started_at ?? $startedAt]);

            if ($leftOnTask <= 0) {
                $task->forceFill([
                    'status' => TaskStatus::Done,
                    'completed_at' => $startedAt->addMinutes($minutes),
                    'proof_url' => $task->type === TaskType::Project ? 'https://github.com/MartinUkropec' : null,
                    'notes' => "## Čo som sa naučil\n\n- Kľúčové pojmy z úlohy *{$task->title}*\n- Odkazy a problémy, na ktoré som narazil",
                ]);
                $index++;
            }

            $task->save();
        }

        $recalculate->handle($user);
    }
}
