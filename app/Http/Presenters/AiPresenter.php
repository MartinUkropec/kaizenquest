<?php

namespace App\Http\Presenters;

use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\ReviewItem;
use App\Models\TutorMessage;
use App\Services\Ai\QuizGenerator;

final class AiPresenter
{
    public function __construct(
        private readonly QuizGenerator $quizzes,
        private readonly CurriculumPresenter $curriculum,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forModule(Module $module): array
    {
        $quiz = Quiz::query()->where('module_id', $module->id)->with('questions')->latest('id')->first();

        return [
            'tutor' => TutorMessage::query()
                ->where('module_id', $module->id)
                ->orderBy('id')
                ->get()
                ->map(fn (TutorMessage $m) => [
                    'id' => $m->id,
                    'role' => $m->role,
                    'content' => $m->content,
                    'html' => $m->role === 'assistant' ? $this->curriculum->markdown($m->content) : null,
                ]),
            'quiz' => $quiz ? $this->quiz($quiz) : null,
            'can_generate_quiz' => $this->quizzes->canGenerate($module),
            'notes_changed' => $quiz === null || $quiz->notes_hash !== $this->quizzes->notesHash($module),
            'min_notes_chars' => QuizGenerator::MIN_NOTES_CHARS,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function quiz(Quiz $quiz): array
    {
        return [
            'id' => $quiz->id,
            'status' => $quiz->status,
            'error' => $quiz->error,
            'created_at' => $quiz->created_at?->toIso8601String(),
            'questions' => $quiz->questions->map(fn (QuizQuestion $q) => $this->question($q))->values()->all(),
        ];
    }

    /**
     * Correct answer and explanation are only revealed once the question has been answered.
     *
     * @return array<string, mixed>
     */
    public function question(QuizQuestion $q): array
    {
        $answered = $q->answered_index !== null;

        return [
            'id' => $q->id,
            'question' => $q->question,
            'options' => $q->options,
            'answered_index' => $q->answered_index,
            'correct_index' => $answered ? $q->correct_index : null,
            'explanation' => $answered ? $q->explanation : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function reviewItem(ReviewItem $item): array
    {
        $q = $item->question;

        return [
            'id' => $item->id,
            'step' => $item->step,
            'due_on' => $item->due_on?->toDateString(),
            'module_title' => $q->quiz->module->title,
            'module_slug' => $q->quiz->module->slug,
            'question' => $q->question,
            'options' => $q->options,
        ];
    }
}
