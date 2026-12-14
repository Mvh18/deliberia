<?php

namespace App\Jobs;

use App\Actions\Resources\RegisterVideo;
use App\Enums\MetadataStatus;
use App\Integrations\Metadata\MetadataUnavailable;
use App\Integrations\Metadata\VideoMetadataProvider;
use App\Models\Resource;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class FetchVideoMetadata implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $resourceId) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function uniqueId(): string
    {
        return (string) $this->resourceId;
    }

    /**
     * @throws MetadataUnavailable
     */
    public function handle(VideoMetadataProvider $provider): void
    {
        $resource = Resource::find($this->resourceId);

        if ($resource === null || $resource->youtube_video_id === null) {
            return;
        }

        $metadata = $provider->fetch($resource->youtube_video_id);

        // Solo se rellenan los campos vacíos o provisionales: lo que el usuario editó a mano se respeta.
        if ($resource->title === '' || $resource->title === RegisterVideo::provisionalTitle($resource->youtube_video_id)) {
            $resource->title = $metadata->title;
        }

        $resource->author ??= $metadata->author;
        $resource->duration_seconds ??= $metadata->durationSeconds;
        $resource->thumbnail_url ??= $metadata->thumbnailUrl;
        $resource->metadata_status = MetadataStatus::Fetched;
        $resource->save();
    }

    /**
     * Se ejecuta cuando se agotan los reintentos: el recurso sigue siendo editable a mano.
     */
    public function failed(?Throwable $exception = null): void
    {
        Resource::whereKey($this->resourceId)->update(['metadata_status' => MetadataStatus::Failed]);
    }
}
