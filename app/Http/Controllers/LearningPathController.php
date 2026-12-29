<?php

namespace App\Http\Controllers;

use App\Http\Requests\Paths\StorePathRequest;
use App\Http\Requests\Paths\UpdatePathRequest;
use App\Models\Attempt;
use App\Models\Concept;
use App\Models\LearningPath;
use App\Models\LearningPathItem;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LearningPathController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $paths = $user->learningPaths()->withProgress()->latest('id')->get();

        return Inertia::render('learning-paths/index', [
            'paths' => $paths->map(fn (LearningPath $path): array => [
                'id' => $path->id,
                'name' => $path->name,
                'description' => $path->description,
                'items_count' => (int) $path->items_count,
                'completed_items_count' => (int) $path->completed_items_count,
                'progress' => $path->progressPercent(),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('learning-paths/create');
    }

    public function store(StorePathRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $path = $user->learningPaths()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Ruta creada.')]);

        return to_route('learning-paths.show', $path);
    }

    public function show(Request $request, LearningPath $learningPath): Response
    {
        Gate::authorize('view', $learningPath);

        /** @var User $user */
        $user = $request->user();

        $path = LearningPath::query()->withProgress()->findOrFail($learningPath->id);
        $items = $path->items()->with('item')->get();

        $resourceIds = $items->where('item_type', 'resource')->pluck('item_id')->all();
        $problemIds = $items->where('item_type', 'problem')->pluck('item_id')->all();
        $conceptIds = $items->where('item_type', 'concept')->pluck('item_id')->all();

        $solved = Attempt::query()->whereIn('problem_id', $problemIds)->where('result', 'solved')->pluck('problem_id')->unique()->all();

        return Inertia::render('learning-paths/show', [
            'path' => [
                'id' => $path->id,
                'name' => $path->name,
                'description' => $path->description,
                'items_count' => (int) $path->items_count,
                'completed_items_count' => (int) $path->completed_items_count,
                'progress' => $path->progressPercent(),
            ],
            'items' => $items->map(function (LearningPathItem $pathItem) use ($solved): ?array {
                $item = $pathItem->item;

                return match (true) {
                    $item instanceof Resource => [
                        'id' => $pathItem->id,
                        'type' => 'resource',
                        'item_id' => $item->id,
                        'title' => $item->title,
                        'subtype' => $item->type->value,
                        'completed' => $item->status->value === 'completed',
                    ],
                    $item instanceof Problem => [
                        'id' => $pathItem->id,
                        'type' => 'problem',
                        'item_id' => $item->id,
                        'title' => $item->title,
                        'subtype' => $item->difficulty?->value,
                        'completed' => in_array($item->id, $solved, true),
                    ],
                    $item instanceof Concept => [
                        'id' => $pathItem->id,
                        'type' => 'concept',
                        'item_id' => $item->id,
                        'title' => $item->name,
                        'subtype' => $item->kind->value,
                        'completed' => $item->isCompleted(),
                        'level' => $item->level?->value,
                        'target_level' => $item->target_level->value,
                    ],
                    default => null,
                };
            })->filter()->values(),
            'candidates' => [
                'resources' => $user->resources()->whereNotIn('id', $resourceIds)->orderBy('title')->get(['id', 'title', 'type']),
                'problems' => $user->problems()->whereNotIn('id', $problemIds)->orderBy('title')->get(['id', 'title', 'difficulty']),
                'concepts' => $user->concepts()->whereNotIn('id', $conceptIds)->orderBy('name')->get(['id', 'name', 'kind', 'level', 'target_level']),
            ],
        ]);
    }

    public function edit(LearningPath $learningPath): Response
    {
        Gate::authorize('update', $learningPath);

        return Inertia::render('learning-paths/edit', ['path' => $learningPath]);
    }

    public function update(UpdatePathRequest $request, LearningPath $learningPath): RedirectResponse
    {
        $learningPath->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Ruta actualizada.')]);

        return to_route('learning-paths.show', $learningPath);
    }

    public function destroy(LearningPath $learningPath): RedirectResponse
    {
        Gate::authorize('delete', $learningPath);

        // Los items caen por la clave foránea; los recursos, problemas y conceptos no se tocan.
        $learningPath->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Ruta eliminada.')]);

        return to_route('learning-paths.index');
    }
}
