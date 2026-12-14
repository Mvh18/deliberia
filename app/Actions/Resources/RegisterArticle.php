<?php

namespace App\Actions\Resources;

use App\Enums\MetadataStatus;
use App\Enums\ResourceStatus;
use App\Enums\ResourceType;
use App\Models\Resource;
use App\Models\User;

class RegisterArticle
{
    /**
     * Registra un artículo, documentación o curso con datos introducidos a mano.
     * Nunca hace peticiones a la URL: no hay metadatos que obtener.
     *
     * @param  array{type: ResourceType, url: string, title: string, author?: string|null, duration_seconds?: int|null}  $data
     */
    public function handle(User $user, array $data): Resource
    {
        return $user->resources()->create([
            'type' => $data['type'],
            'url' => $data['url'],
            'title' => $data['title'],
            'author' => $data['author'] ?? null,
            'duration_seconds' => $data['duration_seconds'] ?? null,
            'status' => ResourceStatus::Pending,
            'metadata_status' => MetadataStatus::NotApplicable,
        ]);
    }
}
