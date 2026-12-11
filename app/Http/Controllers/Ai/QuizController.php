<?php

namespace App\Http\Controllers\Ai;

use App\Domain\Learning\SpacedRepetition;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateQuiz;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\ReviewItem;
use App\Services\Ai\QuizGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class QuizController extends Controller
{
    public function store(Module $module, QuizGenerator $generator): RedirectResponse
    {
        if (! $generator->canGenerate($module)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Na kvíz potrebuješ aspoň '.QuizGenerator::MIN_NOTES_CHARS.' znakov poznámok v úlohách modulu.',
            ]);

            return back();
        }

        $pending = Quiz::query()->where('module_id', $module->id)->where('status', Quiz::PENDING)->exists();

        if (! $pending) {
            $quiz = Quiz::query()->create([
                'module_id' => $module->id,
                'status' => Quiz::PENDING,
                'notes_hash' => $generator->notesHash($module),
            ]);

            GenerateQuiz::dispatch($quiz);
        }

        return back();
    }

    public function answer(Request $request, QuizQuestion $question, SpacedRepetition $sr): RedirectResponse
    {
        abort_if($question->answered_index !== null, 409, 'Na otázku už bolo odpovedané.');

        $index = (int) $request->validate(['answer' => ['required', 'integer', 'between:0,'.(count($question->options) - 1)]])['answer'];

        $question->update(['answered_index' => $index, 'answered_at' => now()]);

        if ($index !== $question->correct_index) {
            $schedule = $sr->start(CarbonImmutable::today());

            ReviewItem::query()->firstOrCreate(
                ['quiz_question_id' => $question->id],
                ['step' => $schedule['step'], 'due_on' => $schedule['due_on']],
            );
        }

        $quiz = $question->quiz;

        if ($quiz->questions()->whereNull('answered_index')->doesntExist()) {
            $quiz->update(['completed_at' => now()]);
        }

        return back();
    }
}
