<?php

namespace App\Http\Controllers;

use App\Actions\Resources\DeleteResource;
use App\Actions\Resources\RegisterArticle;
use App\Actions\Resources\RegisterVideo;
use App\Enums\ResourceStatus;
use App\Enums\ResourceType;
use App\Http\Requests\Resources\StoreResourceRequest;
use App\Http\Requests\Resources\UpdateResourceRequest;
use App\Models\Concept;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ResourceController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $type = ResourceType::tryFrom((string) $request->query('type'));
        $status = ResourceStatus::tryFrom((string) $request->query('status'));

        $resources = $user->resources()
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('resources/index', [
            'resources' => $resources,
            'filters' => [
                'type' => $type?->value,
                'status' => $status?->value,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('resources/create', [
            'concepts' => $this->conceptOptions($request),
        ]);
    }

    public function store(StoreResourceRequest $request, RegisterVideo $registerVideo, RegisterArticle $registerArticle): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($request->isVideo()) {
            $resource = $registerVideo->handle($user, $request->string('url')->toString());

            Inertia::flash('toast', $resource->wasRecentlyCreated
                ? ['type' => 'success', 'message' => __('Video registrado. Los metadatos se están obteniendo.')]
                : ['type' => 'info', 'message' => __('Ya tenías este video registrado.')]);
        } else {
            /** @var array{type: string, url: string, title: string, author?: string|null, duration_seconds?: int|null} $data */
            $data = $request->safe()->except('concept_ids');

            $resource = $registerArticle->handle($user, [...$data, 'type' => ResourceType::from($data['type'])]);

            Inertia::flash('toast', ['type' => 'success', 'message' => __('Recurso registrado.')]);
        }

        // Los conceptos solo se añaden: si el video ya existía, no se le quitan los que tuviera.
        $resource->concepts()->syncWithoutDetaching($this->conceptIds($request));

        return to_route('resources.show', $resource);
    }

    public function show(Resource $resource): Response
    {
        Gate::authorize('view', $resource);

        return Inertia::render('resources/show', [
            'resource' => $resource->load('concepts:id,name,kind'),
            // En videos, por segundo del video; en el resto, la más reciente primero.
            'notes' => $resource->type === ResourceType::Video
                ? $resource->notes()->orderByRaw('timestamp_seconds asc nulls last')->orderBy('id')->get()
                : $resource->notes()->latest('id')->get(),
        ]);
    }

    public function edit(Request $request, Resource $resource): Response
    {
        Gate::authorize('update', $resource);

        return Inertia::render('resources/edit', [
            'resource' => $resource->load('concepts:id,name,kind'),
            'concepts' => $this->conceptOptions($request),
        ]);
    }

    public function update(UpdateResourceRequest $request, Resource $resource): RedirectResponse
    {
        Gate::authorize('update', $resource);

        $resource->update($request->safe()->except('concept_ids'));

        // Sin la clave `concept_ids` los conceptos no se tocan; vacía, se quitan todos.
        if ($request->has('concept_ids')) {
            $resource->concepts()->sync($this->conceptIds($request));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recurso actualizado.')]);

        return to_route('resources.show', $resource);
    }

    public function destroy(Resource $resource, DeleteResource $deleteResource): RedirectResponse
    {
        Gate::authorize('delete', $resource);

        $deleteResource->handle($resource);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recurso eliminado.')]);

        return to_route('resources.index');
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
}
