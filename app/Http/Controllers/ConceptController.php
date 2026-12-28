<?php

namespace App\Http\Controllers;

use App\Actions\Concepts\DeleteConcept;
use App\Enums\ConceptKind;
use App\Http\Requests\Concepts\StoreConceptRequest;
use App\Http\Requests\Concepts\UpdateConceptRequest;
use App\Models\Concept;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ConceptController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $kind = ConceptKind::tryFrom((string) $request->query('kind'));

        $concepts = $user->concepts()
            ->when($kind, fn ($query) => $query->where('kind', $kind))
            ->withCount(['prerequisites', 'resources', 'problems'])
            ->orderBy('name')
            ->get();

        return Inertia::render('concepts/index', [
            'concepts' => $concepts,
            'filters' => ['kind' => $kind?->value],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('concepts/create');
    }

    public function store(StoreConceptRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $concept = $user->concepts()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Concepto creado.')]);

        return to_route('concepts.show', $concept);
    }

    public function show(Request $request, Concept $concept): Response
    {
        Gate::authorize('view', $concept);

        /** @var User $user */
        $user = $request->user();

        $concept->load([
            'prerequisites:id,name,kind',
            'dependents:id,name,kind',
            'resources:id,title,type,status,thumbnail_url',
            'problems:id,title,difficulty,is_paid_only',
        ]);

        // Candidatos a prerrequisito: cualquier otro concepto propio que aún no lo sea.
        $available = $user->concepts()
            ->whereKeyNot($concept->id)
            ->whereNotIn('id', $concept->prerequisites->modelKeys())
            ->orderBy('name')
            ->get(['id', 'name', 'kind']);

        return Inertia::render('concepts/show', [
            'concept' => $concept,
            'available' => $available,
            'notes' => $concept->notes()->latest('id')->get(),
        ]);
    }

    public function edit(Concept $concept): Response
    {
        Gate::authorize('update', $concept);

        return Inertia::render('concepts/edit', ['concept' => $concept]);
    }

    public function update(UpdateConceptRequest $request, Concept $concept): RedirectResponse
    {
        $concept->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Concepto actualizado.')]);

        return to_route('concepts.show', $concept);
    }

    public function destroy(Concept $concept, DeleteConcept $deleteConcept): RedirectResponse
    {
        Gate::authorize('delete', $concept);

        $deleteConcept->handle($concept);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Concepto eliminado.')]);

        return to_route('concepts.index');
    }
}
