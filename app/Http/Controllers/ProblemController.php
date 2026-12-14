<?php

namespace App\Http\Controllers;

use App\Actions\Problems\DeleteProblem;
use App\Actions\Problems\RegisterProblem;
use App\Enums\ConceptKind;
use App\Enums\Difficulty;
use App\Http\Requests\Problems\StoreProblemRequest;
use App\Http\Requests\Problems\UpdateProblemRequest;
use App\Models\Concept;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProblemController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $difficulty = Difficulty::tryFrom((string) $request->query('difficulty'));
        $conceptId = $request->integer('concept') ?: null;

        $problems = $user->problems()
            ->when($difficulty, fn ($query) => $query->where('difficulty', $difficulty))
            ->when($conceptId, fn ($query) => $query->whereHas('concepts', fn ($q) => $q->whereKey($conceptId)))
            ->with('concepts:id,name,kind')
            ->withCount('attempts')
            ->withExists(['attempts as solved' => fn ($query) => $query->where('result', 'solved')])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('problems/index', [
            'problems' => $problems,
            'filters' => [
                'difficulty' => $difficulty?->value,
                'concept' => $conceptId,
            ],
            'concepts' => $this->conceptOptions($request),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('problems/create', [
            'concepts' => $this->conceptOptions($request),
        ]);
    }

    public function store(StoreProblemRequest $request, RegisterProblem $registerProblem): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $problem = $registerProblem->handle($user, $request->string('url')->toString());

        Inertia::flash('toast', $problem->wasRecentlyCreated
            ? ['type' => 'success', 'message' => __('Problema registrado. Los metadatos se están obteniendo.')]
            : ['type' => 'info', 'message' => __('Ya tenías este problema registrado.')]);

        // Los conceptos solo se añaden: si el problema ya existía, no se le quitan los que tuviera.
        $problem->concepts()->syncWithoutDetaching($this->conceptIds($request));

        return to_route('problems.show', $problem);
    }

    public function show(Request $request, Problem $problem): Response
    {
        Gate::authorize('view', $problem);

        return Inertia::render('problems/show', [
            'problem' => $problem->load('concepts:id,name,kind'),
            // Del más reciente al más antiguo.
            'attempts' => $problem->attempts()
                ->with('pattern:id,name')
                ->orderByDesc('attempted_at')
                ->orderByDesc('id')
                ->get(),
            'patterns' => $this->patternOptions($request),
            'notes' => $problem->notes()->latest('id')->get(),
        ]);
    }

    public function edit(Request $request, Problem $problem): Response
    {
        Gate::authorize('update', $problem);

        return Inertia::render('problems/edit', [
            'problem' => $problem->load('concepts:id,name,kind'),
            'concepts' => $this->conceptOptions($request),
        ]);
    }

    public function update(UpdateProblemRequest $request, Problem $problem): RedirectResponse
    {
        Gate::authorize('update', $problem);

        $problem->update($request->safe()->except('concept_ids'));

        // Sin la clave `concept_ids` los conceptos no se tocan; vacía, se quitan todos.
        if ($request->has('concept_ids')) {
            $problem->concepts()->sync($this->conceptIds($request));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Problema actualizado.')]);

        return to_route('problems.show', $problem);
    }

    public function destroy(Problem $problem, DeleteProblem $deleteProblem): RedirectResponse
    {
        Gate::authorize('delete', $problem);

        $deleteProblem->handle($problem);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Problema eliminado.')]);

        return to_route('problems.index');
    }

    /**
     * @return list<int>
     */
    private function conceptIds(Request $request): array
    {
        /** @var list<int|string> $ids */
        $ids = $request->input('concept_ids', []);

        return array_map(intval(...), $ids);
    }

    /**
     * @return Collection<int, Concept>
     */
    private function conceptOptions(Request $request): Collection
    {
        /** @var User $user */
        $user = $request->user();

        return $user->concepts()->orderBy('name')->get(['id', 'name', 'kind']);
    }

    /**
     * @return Collection<int, Concept>
     */
    private function patternOptions(Request $request): Collection
    {
        /** @var User $user */
        $user = $request->user();

        return $user->concepts()->where('kind', ConceptKind::Pattern)->orderBy('name')->get(['id', 'name', 'kind']);
    }
}
