<?php

namespace App\Http\Controllers\Ai;

use App\Domain\Learning\SpacedRepetition;
use App\Http\Controllers\Controller;
use App\Http\Presenters\AiPresenter;
use App\Models\ReviewItem;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(AiPresenter $presenter): Response
    {
        $today = CarbonImmutable::today();

        return Inertia::render('reviews/Index', [
            'due' => ReviewItem::query()
                ->due($today)
                ->with('question.quiz.module')
                ->orderBy('due_on')
                ->orderBy('id')
                ->get()
                ->map(fn (ReviewItem $item) => $presenter->reviewItem($item)),
            'upcoming' => ReviewItem::query()
                ->whereNull('mastered_at')
                ->whereDate('due_on', '>', $today)
                ->count(),
            'mastered' => ReviewItem::query()->whereNotNull('mastered_at')->count(),
            'intervals' => SpacedRepetition::INTERVALS,
        ]);
    }

    public function answer(Request $request, ReviewItem $reviewItem, SpacedRepetition $sr): RedirectResponse
    {
        $question = $reviewItem->question;
        $index = (int) $request->validate(['answer' => ['required', 'integer', 'between:0,'.(count($question->options) - 1)]])['answer'];
        $correct = $index === $question->correct_index;

        $next = $sr->schedule($reviewItem->step, $correct, CarbonImmutable::today());

        $reviewItem->update([
            'step' => $next['step'],
            'due_on' => $next['due_on'],
            'last_reviewed_at' => now(),
            'mastered_at' => $next['mastered'] ? now() : null,
        ]);

        Inertia::flash('review', [
            'correct' => $correct,
            'correct_option' => $question->options[$question->correct_index] ?? '',
            'explanation' => $question->explanation,
            'next_due_on' => $next['due_on']?->toDateString(),
            'mastered' => $next['mastered'],
        ]);

        return back();
    }
}
