<?php

namespace App\Http\Controllers\Learning;

use App\Http\Controllers\Controller;
use App\Http\Presenters\AiPresenter;
use App\Http\Presenters\CurriculumPresenter;
use App\Models\Module;
use App\Models\Phase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ModuleController extends Controller
{
    public function show(Module $module, CurriculumPresenter $presenter, AiPresenter $ai): Response
    {
        $module->load(['phase', 'tasks' => fn ($q) => $q->withSum('timeEntries as logged_minutes', 'minutes')]);

        return Inertia::render('modules/Show', [
            'module' => $presenter->module($module),
            'ai' => $ai->forModule($module),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phase_id' => ['required', 'exists:phases,id'],
            'title' => ['required', 'string', 'max:255'],
            'goal' => ['nullable', 'string', 'max:2000'],
            'definition_of_done' => ['nullable', 'string', 'max:5000'],
        ]);

        $phase = Phase::query()->findOrFail((int) $data['phase_id']);

        $module = $phase->modules()->create([
            ...$data,
            'slug' => 'custom-'.Str::slug($data['title']).'-'.Str::lower(Str::random(5)),
            'position' => (int) $phase->modules()->max('position') + 1,
            'is_custom' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modul pridaný.']);

        return to_route('modules.show', $module);
    }

    public function update(Request $request, Module $module): RedirectResponse
    {
        $module->update($request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'goal' => ['nullable', 'string', 'max:2000'],
            'definition_of_done' => ['nullable', 'string', 'max:5000'],
            'known_percent' => ['sometimes', 'integer', 'between:0,100'],
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modul uložený.']);

        return back();
    }

    public function destroy(Module $module): RedirectResponse
    {
        abort_unless($module->is_custom, 403, 'Moduly z učebného plánu sa nemažú, môžeš preskočiť ich úlohy.');

        $module->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modul zmazaný.']);

        return to_route('roadmap');
    }

    /**
     * Persist a new module order within one phase.
     */
    public function reorder(Request $request, Phase $phase): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ])['ids'];

        DB::transaction(function () use ($phase, $ids) {
            foreach (array_values($ids) as $index => $id) {
                $phase->modules()->whereKey($id)->update(['position' => $index + 1]);
            }
        });

        return back();
    }
}
