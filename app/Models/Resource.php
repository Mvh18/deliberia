<?php

namespace App\Models;

use App\Enums\MetadataStatus;
use App\Enums\ResourceStatus;
use App\Enums\ResourceType;
use Database\Factories\ResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;

/**
 * Material de estudio que se consume: video de YouTube, artículo o curso.
 *
 * @property int $id
 * @property int $user_id
 * @property ResourceType $type
 * @property string $url
 * @property string|null $youtube_video_id
 * @property string $title
 * @property string|null $author
 * @property int|null $duration_seconds
 * @property string|null $thumbnail_url
 * @property ResourceStatus $status
 * @property MetadataStatus $metadata_status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'url', 'youtube_video_id', 'title', 'author', 'duration_seconds', 'thumbnail_url', 'status', 'metadata_status'])]
class Resource extends Model
{
    /** @use HasFactory<ResourceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ResourceType::class,
            'status' => ResourceStatus::class,
            'metadata_status' => MetadataStatus::class,
            'duration_seconds' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphToMany<Concept, $this>
     */
    public function concepts(): MorphToMany
    {
        return $this->morphToMany(Concept::class, 'conceptable');
    }

    /**
     * Apariciones en rutas de aprendizaje.
     *
     * @return MorphMany<LearningPathItem, $this>
     */
    public function pathItems(): MorphMany
    {
        return $this->morphMany(LearningPathItem::class, 'item');
    }

    /**
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable');
    }
}
