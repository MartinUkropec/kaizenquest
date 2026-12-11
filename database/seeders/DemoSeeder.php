<?php

namespace Database\Seeders;

use App\Actions\Gamification\AwardBadges;
use App\Actions\Planning\RecalculateSchedule;
use App\Domain\Gamification\XpRules;
use App\Domain\Llm\CostCalculator;
use App\Domain\Llm\LlmResponse;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\LlmCall;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\Retrospective;
use App\Models\ReviewItem;
use App\Models\Task;
use App\Models\TutorMessage;
use App\Models\User;
use App\Models\XpEvent;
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

        $this->seedRetrospectivesAndXp($start, $today);
        $this->seedAiActivity($today);
        $recalculate->handle($user);
        app(AwardBadges::class)->handle();
    }

    /**
     * Sample AI history (no API calls): a tutor exchange, an answered quiz with items in
     * spaced repetition and a month of logged LLM usage for the cost page.
     */
    private function seedAiActivity(CarbonImmutable $today): void
    {
        $module = Module::query()->where('slug', 'llm-fundamentals')->first();

        if ($module === null) {
            return;
        }

        $module->tasks()->where('slug', 'llm-fundamentals-how-models-work-notes')->update(['notes' => <<<'MD'
            ## Ako fungujú LLM
            - Model predikuje ďalší **token**, nie slovo; slovenčina má viac tokenov na slovo ako angličtina.
            - Kontextové okno = vstup + výstup; dlhý kontext je drahší a pomalší.
            - Temperature mení náhodnosť výberu tokenu, nie „kreativitu“ vedomostí.
            - Platí sa zvlášť za vstupné a výstupné tokeny; výstup je ~5× drahší.
            - Prompt caching: opakovaný prefix (systémový prompt) sa účtuje lacnejšie.
            MD]);

        TutorMessage::query()->create(['module_id' => $module->id, 'role' => 'user', 'content' => 'Prečo je výstup drahší ako vstup?']);
        TutorMessage::query()->create(['module_id' => $module->id, 'role' => 'assistant', 'content' => "Dobrá otázka. Skús sa zamyslieť: vstupné tokeny model spracuje **naraz, paralelne**. Ako je to pri generovaní výstupu?\n\nNápoveda: čo musí model urobiť pred tým, než vygeneruje 2. token odpovede?"]);

        $quiz = Quiz::query()->create(['module_id' => $module->id, 'status' => Quiz::READY, 'notes_hash' => 'demo', 'completed_at' => $today->subDays(2)]);
        $questions = [
            ['Čo model v skutočnosti predikuje?', ['Ďalšie slovo', 'Ďalší token', 'Celú vetu', 'Ďalší znak'], 1, 1],
            ['Čo ovplyvňuje temperature?', ['Dĺžku odpovede', 'Náhodnosť výberu tokenu', 'Cenu volania', 'Veľkosť kontextu'], 1, 1],
            ['Prečo je slovenský prompt drahší ako anglický?', ['Vyššia sadzba za jazyk', 'Viac tokenov na slovo', 'Pomalší model', 'Nie je drahší'], 1, 3],
            ['Čo zlacní prompt caching?', ['Výstupné tokeny', 'Opakovaný prefix vstupu', 'Všetky tokeny', 'Iba obrázky'], 1, 1],
            ['Čo patrí do kontextového okna?', ['Len vstup', 'Len výstup', 'Vstup aj výstup', 'Len systémový prompt'], 2, 0],
        ];

        foreach ($questions as [$question, $options, $correct, $answered]) {
            $q = $quiz->questions()->create([
                'question' => $question,
                'options' => $options,
                'correct_index' => $correct,
                'explanation' => 'Pozri poznámky k modulu LLM základy.',
                'answered_index' => $answered,
                'answered_at' => $today->subDays(2),
            ]);

            if ($answered !== $correct) {
                ReviewItem::query()->create(['quiz_question_id' => $q->id, 'step' => 0, 'due_on' => $today->subDay()]);
            }
        }

        $costs = app(CostCalculator::class);
        $features = ['tutor' => [3000, 300], 'quiz' => [2500, 900], 'weekly_review' => [4000, 700]];

        for ($day = 27; $day >= 0; $day--) {
            foreach ($features as $feature => [$in, $out]) {
                if (mt_rand(0, 100) > ($feature === 'tutor' ? 70 : 15)) {
                    continue;
                }

                $response = new LlmResponse('', 'claude-opus-5-5', 'end_turn', $in + mt_rand(0, 2000), $out + mt_rand(0, 400), $feature === 'tutor' ? 2500 : 0);
                LlmCall::query()->create([
                    'feature' => $feature,
                    'model' => $response->model,
                    'status' => 'ok',
                    'stop_reason' => 'end_turn',
                    'input_tokens' => $response->inputTokens,
                    'output_tokens' => $response->outputTokens,
                    'cache_read_tokens' => $response->cacheReadTokens,
                    'cost_usd' => $costs->cost($response),
                    'latency_ms' => mt_rand(1200, 9000),
                ])->forceFill(['created_at' => $today->subDays($day)->setTime(mt_rand(17, 22), mt_rand(0, 59))])->save();
            }
        }
    }

    private function seedRetrospectivesAndXp(CarbonImmutable $start, CarbonImmutable $today): void
    {
        $rules = new XpRules;

        Task::query()->where('status', TaskStatus::Done)->each(function (Task $task) use ($rules) {
            XpEvent::query()->create([
                'amount' => $rules->forTask($task->type, $task->difficulty),
                'reason' => "Úloha: {$task->title}",
                'source_type' => $task->getMorphClass(),
                'source_id' => $task->id,
                'occurred_at' => $task->completed_at,
            ]);
        });

        $notes = [
            ['Tokeny a ceny mi konečne dávajú zmysel.', 'Dva večery vypadli kvôli klientovi.', 'Dokončiť structured outputs.'],
            ['Tool calling fungoval na prvý pokus.', 'Streaming v Inertii ma potrápil.', 'Začať RAG, pripraviť dataset.'],
            ['pgvector nasadený lokálne, recall@5 = 0,8.', 'Chunking som prepisoval trikrát.', 'Hybridné vyhľadávanie a evals.'],
        ];

        foreach ($notes as $i => [$well, $badly, $next]) {
            $week = $today->startOfWeek()->subWeeks(count($notes) - $i);

            if ($week->lt($start)) {
                continue;
            }

            $retro = Retrospective::query()->create([
                'week_start' => $week,
                'went_well' => $well,
                'went_badly' => $badly,
                'next_week' => $next,
                'energy' => 3 + ($i % 2),
            ]);

            XpEvent::query()->create([
                'amount' => XpRules::RETROSPECTIVE,
                'reason' => 'Týždenná retrospektíva',
                'source_type' => $retro->getMorphClass(),
                'source_id' => $retro->id,
                'occurred_at' => $week->addDays(4)->setTime(18, 0),
            ]);
        }
    }
}
