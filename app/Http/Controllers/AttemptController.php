<?php

namespace App\Http\Controllers;

use App\Enums\ConceptKind;
use App\Http\Requests\Attempts\StoreAttemptRequest;
use App\Http\Requests\Attempts\UpdateAttemptRequest;
use App\Models\Attempt;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttemptController extends Controller
{
    public function store(StoreAttemptRequest $request, Problem $problem): RedirectResponse
    {
        $problem->attempts()->create($this->attributes($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intento registrado.')]);

        return to_route('problems.show', $problem);
    }

    public function edit(Request $request, Attempt $attempt): Response
    {
        Gate::authorize('update', $attempt);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('attempts/edit', [
            'attempt' => $attempt->load('problem:id,title'),
            'patterns' => $user->concepts()->where('kind', ConceptKind::Pattern)->orderBy('name')->get(['id', 'name', 'kind']),
        ]);
    }

    public function update(UpdateAttemptRequest $request, Attempt $attempt): RedirectResponse
    {
        $attempt->update($this->attributes($request, $attempt));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intento actualizado.')]);

        return to_route('problems.show', $attempt->problem_id);
    }

    public function destroy(Attempt $attempt): RedirectResponse
    {
        Gate::authorize('delete', $attempt);

        $problemId = $attempt->problem_id;
        $attempt->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intento eliminado.')]);

        return to_route('problems.show', $problemId);
    }

    /**
     * Sin fecha, el intento es de ahora (al editar se conserva la que tenía).
     *
     * @return array<string, mixed>
     */
    private function attributes(StoreAttemptRequest $request, ?Attempt $attempt = null): array
    {
        $data = $request->validated();
        $data['attempted_at'] ??= $attempt instanceof Attempt ? $attempt->attempted_at : now();

        return $data;
    }
}
