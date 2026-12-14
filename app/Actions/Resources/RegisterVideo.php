<?php

namespace App\Actions\Resources;

use App\Enums\MetadataStatus;
use App\Enums\ResourceStatus;
use App\Enums\ResourceType;
use App\Jobs\FetchVideoMetadata;
use App\Models\Resource;
use App\Models\User;
use App\Support\ExternalUrls\YouTubeUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use InvalidArgumentException;

class RegisterVideo
{
    /**
     * Título provisional hasta que el job de metadatos obtiene el real.
     */
    public static function provisionalTitle(string $videoId): string
    {
        return "YouTube {$videoId}";
    }

    /**
     * Registra un video por su URL. Si el usuario ya tiene ese video, devuelve el existente
     * (`wasRecentlyCreated` indica cuál de los dos casos ocurrió).
     *
     * Los metadatos se piden en segundo plano: esta acción nunca llama a YouTube.
     */
    public function handle(User $user, string $url): Resource
    {
        $videoId = YouTubeUrl::parse($url)
            ?? throw new InvalidArgumentException('La URL no es un video de YouTube.');

        $existing = $this->find($user, $videoId);

        if ($existing !== null) {
            return $existing;
        }

        try {
            $resource = $user->resources()->create([
                'type' => ResourceType::Video,
                'url' => "https://www.youtube.com/watch?v={$videoId}",
                'youtube_video_id' => $videoId,
                'title' => self::provisionalTitle($videoId),
                'status' => ResourceStatus::Pending,
                'metadata_status' => MetadataStatus::Pending,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dos altas simultáneas del mismo video: gana la primera.
            return $this->find($user, $videoId) ?? throw new InvalidArgumentException('No se pudo registrar el video.');
        }

        FetchVideoMetadata::dispatch($resource->id)->afterCommit();

        return $resource;
    }

    private function find(User $user, string $videoId): ?Resource
    {
        return $user->resources()->where('youtube_video_id', $videoId)->first();
    }
}
