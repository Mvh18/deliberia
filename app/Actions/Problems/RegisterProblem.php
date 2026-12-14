<?php

namespace App\Actions\Problems;

use App\Enums\MetadataStatus;
use App\Enums\Platform;
use App\Jobs\FetchProblemMetadata;
use App\Models\Problem;
use App\Models\User;
use App\Support\ExternalUrls\LeetCodeUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use InvalidArgumentException;

class RegisterProblem
{
    /**
     * Título provisional hasta que el job de metadatos obtiene el real: `two-sum` → "Two Sum".
     */
    public static function provisionalTitle(string $slug): string
    {
        return Str::headline($slug);
    }

    /**
     * Registra un problema por su URL. Si el usuario ya lo tiene (misma plataforma y slug,
     * sea cual sea la variante de la URL), devuelve el existente.
     *
     * Los metadatos se piden en segundo plano: esta acción nunca llama a la plataforma.
     */
    public function handle(User $user, string $url): Problem
    {
        $reference = LeetCodeUrl::parse($url)
            ?? throw new InvalidArgumentException('La URL no es un problema de LeetCode.');

        $existing = $this->find($user, $reference->slug);

        if ($existing !== null) {
            return $existing;
        }

        try {
            $problem = $user->problems()->create([
                'platform' => Platform::LeetCode,
                'slug' => $reference->slug,
                'url' => $reference->canonicalUrl(),
                'title' => self::provisionalTitle($reference->slug),
                'metadata_status' => MetadataStatus::Pending,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dos altas simultáneas del mismo problema: gana la primera.
            return $this->find($user, $reference->slug) ?? throw new InvalidArgumentException('No se pudo registrar el problema.');
        }

        FetchProblemMetadata::dispatch($problem->id)->afterCommit();

        return $problem;
    }

    private function find(User $user, string $slug): ?Problem
    {
        return $user->problems()->where('platform', Platform::LeetCode)->where('slug', $slug)->first();
    }
}
