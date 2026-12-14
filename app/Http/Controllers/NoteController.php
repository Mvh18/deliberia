<?php

namespace App\Http\Controllers;

use App\Http\Requests\Notes\StoreNoteRequest;
use App\Http\Requests\Notes\UpdateNoteRequest;
use App\Models\Note;
use App\Models\Problem;
use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class NoteController extends Controller
{
    public function storeForResource(StoreNoteRequest $request, Resource $resource): RedirectResponse
    {
        $resource->notes()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Nota añadida.')]);

        return to_route('resources.show', $resource);
    }

    public function storeForProblem(StoreNoteRequest $request, Problem $problem): RedirectResponse
    {
        $problem->notes()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Nota añadida.')]);

        return to_route('problems.show', $problem);
    }

    public function update(UpdateNoteRequest $request, Note $note): RedirectResponse
    {
        $note->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Nota actualizada.')]);

        return $this->backToNotable($note);
    }

    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Nota eliminada.')]);

        return $this->backToNotable($note);
    }

    private function backToNotable(Note $note): RedirectResponse
    {
        return $note->notable_type === 'problem'
            ? to_route('problems.show', $note->notable_id)
            : to_route('resources.show', $note->notable_id);
    }
}
