<?php

namespace App\Actions\Paths;

use App\Actions\Problems\RegisterProblem;
use App\Actions\Resources\RegisterVideo;
use App\Enums\ConceptKind;
use App\Models\Concept;
use App\Models\LearningPath;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use App\Support\ExternalUrls\LeetCodeUrl;
use App\Support\ExternalUrls\YouTubeUrl;
use Illuminate\Database\UniqueConstraintViolationException;

class ImportLearningPath
{
    public function __construct(
        private readonly RegisterVideo $registerVideo,
        private readonly RegisterProblem $registerProblem,
        private readonly AddPathItem $addPathItem,
    ) {}

    /**
     * Crea (o completa) una ruta a partir de grupos por concepto con URLs de videos y problemas.
     *
     * Es idempotente: la ruta se identifica por nombre y usuario, los conceptos por nombre sin
     * distinguir mayúsculas, y los videos, problemas y elementos de la ruta por su clave única.
     * Una URL no válida se anota como rechazada y no detiene el resto.
     *
     * @param  array{name: string, description?: string|null, groups: list<array{concept: string, kind?: string|null, items: list<array{url: string}>}>}  $data
     */
    public function handle(User $user, array $data): ImportResult
    {
        $result = new ImportResult;

        $path = $user->learningPaths()->where('name', $data['name'])->first();

        if ($path === null) {
            $path = $user->learningPaths()->create(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $result->created('paths');
        } else {
            $result->reused('paths');
        }

        foreach ($data['groups'] as $group) {
            $concept = $this->concept($user, $group['concept'], ConceptKind::tryFrom($group['kind'] ?? '') ?? ConceptKind::Concept, $result);

            foreach ($group['items'] as $entry) {
                $this->importItem($user, $path, $concept, $entry['url'], $result);
            }
        }

        return $result;
    }

    private function importItem(User $user, LearningPath $path, Concept $concept, string $url, ImportResult $result): void
    {
        if (YouTubeUrl::parse($url) !== null) {
            $item = $this->registerVideo->handle($user, $url);
            $what = 'videos';
        } elseif (LeetCodeUrl::parse($url) !== null) {
            $item = $this->registerProblem->handle($user, $url);
            $what = 'problems';
        } else {
            $result->reject($url, $this->rejectionReason($url));

            return;
        }

        $item->wasRecentlyCreated ? $result->created($what) : $result->reused($what);

        $item->concepts()->syncWithoutDetaching([$concept->id]);

        $this->addToPath($path, $item, $result);
    }

    private function addToPath(LearningPath $path, Resource|Problem $item, ImportResult $result): void
    {
        $pathItem = $this->addPathItem->handle($path, $item);

        $pathItem->wasRecentlyCreated ? $result->created('path_items') : $result->reused('path_items');
    }

    private function concept(User $user, string $name, ConceptKind $kind, ImportResult $result): Concept
    {
        $name = trim($name);
        $find = fn (): ?Concept => $user->concepts()->whereRaw('lower(name) = lower(?)', [$name])->first();

        $concept = $find();

        if ($concept !== null) {
            $result->reused('concepts');

            return $concept;
        }

        try {
            $concept = $user->concepts()->create(['kind' => $kind, 'name' => $name]);
            $result->created('concepts');
        } catch (UniqueConstraintViolationException) {
            $concept = $find() ?? throw new \RuntimeException("No se pudo crear el concepto «{$name}».");
            $result->reused('concepts');
        }

        return $concept;
    }

    private function rejectionReason(string $url): string
    {
        if (! YouTubeUrl::hasSupportedHost($url) && ! LeetCodeUrl::hasSupportedHost($url)) {
            return 'Dominio no soportado (solo YouTube y LeetCode).';
        }

        return YouTubeUrl::hasSupportedHost($url)
            ? 'La URL no es un video de YouTube.'
            : 'La URL no es un problema de LeetCode.';
    }
}
