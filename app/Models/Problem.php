<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\MetadataStatus;
use App\Enums\Platform;
use Database\Factories\ProblemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;

/**
 * Problema de una plataforma externa. Solo se guardan datos mínimos: nunca el enunciado.
 *
 * @property int $id
 * @property int $user_id
 * @property Platform $platform
 * @property string $slug
 * @property string $url
 * @property string $title
 * @property Difficulty|null $difficulty
 * @property bool $is_paid_only
 * @property MetadataStatus $metadata_status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['platform', 'slug', 'url', 'title', 'difficulty', 'is_paid_only', 'metadata_status'])]
class Problem extends Model
{
    /** @use HasFactory<ProblemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'difficulty' => Difficulty::class,
            'is_paid_only' => 'boolean',
            'metadata_status' => MetadataStatus::class,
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
     * @return HasMany<Attempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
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
