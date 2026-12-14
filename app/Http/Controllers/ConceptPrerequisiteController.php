<?php

namespace App\Http\Controllers;

use App\Actions\Concepts\AddPrerequisite;
use App\Http\Requests\Concepts\AddPrerequisiteRequest;
use App\Models\Concept;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ConceptPrerequisiteController extends Controller
{
    public function store(AddPrerequisiteRequest $request, Concept $concept, AddPrerequisite $addPrerequisite): RedirectResponse
    {
        $prerequisite = Concept::findOrFail($request->integer('prerequisite_id'));

        $addPrerequisite->handle($concept, $prerequisite);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Prerrequisito añadido.')]);

        return to_route('concepts.show', $concept);
    }

    public function destroy(Concept $concept, Concept $prerequisite): RedirectResponse
    {
        Gate::authorize('update', $concept);
        Gate::authorize('view', $prerequisite);

        $concept->prerequisites()->detach($prerequisite->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Prerrequisito quitado.')]);

        return to_route('concepts.show', $concept);
    }
}
