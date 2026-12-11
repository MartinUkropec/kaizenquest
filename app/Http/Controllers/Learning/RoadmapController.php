<?php

namespace App\Http\Controllers\Learning;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CurriculumPresenter;
use App\Models\Phase;
use App\Support\Curriculum;
use Inertia\Inertia;
use Inertia\Response;

class RoadmapController extends Controller
{
    public function __invoke(Curriculum $curriculum, CurriculumPresenter $presenter): Response
    {
        return Inertia::render('roadmap/Index', [
            'phases' => $curriculum->phases()->map(fn (Phase $p) => $presenter->phase($p))->values(),
        ]);
    }
}
