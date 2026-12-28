<?php

namespace App\Http\Controllers;

use App\Actions\Paths\AddPathItem;
use App\Actions\Paths\ReorderPathItems;
use App\Http\Requests\Paths\AddPathItemRequest;
use App\Http\Requests\Paths\ReorderPathItemsRequest;
use App\Models\Concept;
use App\Models\LearningPath;
use App\Models\LearningPathItem;
use App\Models\Problem;
use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use LogicException;

class LearningPathItemController extends Controller
{
    public function store(AddPathItemRequest $request, LearningPath $learningPath, AddPathItem $addPathItem): RedirectResponse
    {
        $id = $request->integer('item_id');
        $item = match ($request->input('item_type')) {
            'resource' => Resource::findOrFail($id),
            'problem' => Problem::findOrFail($id),
            'concept' => Concept::findOrFail($id),
            default => throw new LogicException('Tipo de elemento de ruta no contemplado.'),
        };

        $addPathItem->handle($learningPath, $item);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Elemento añadido a la ruta.')]);

        return to_route('learning-paths.show', $learningPath);
    }

    public function destroy(LearningPath $learningPath, LearningPathItem $item): RedirectResponse
    {
        Gate::authorize('update', $learningPath);
        abort_unless($item->learning_path_id === $learningPath->id, 404);

        // Solo se quita de la ruta: el recurso, problema o concepto sigue en su biblioteca.
        $item->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Elemento quitado de la ruta.')]);

        return to_route('learning-paths.show', $learningPath);
    }

    public function reorder(ReorderPathItemsRequest $request, LearningPath $learningPath, ReorderPathItems $reorderPathItems): RedirectResponse
    {
        /** @var list<int> $ids */
        $ids = array_map(intval(...), $request->input('ids', []));

        $reorderPathItems->handle($learningPath, $ids);

        return to_route('learning-paths.show', $learningPath);
    }
}
