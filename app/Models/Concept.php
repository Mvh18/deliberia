<?php

namespace App\Models;

use App\Enums\ConceptKind;
use App\Enums\ConceptLevel;
use Database\Factories\ConceptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;

/**
 * Unidad de conocimiento a dominar (concepto) o patrón de algoritmos.
 *
 * @property int $id
 * @property int $user_id
 * @property ConceptKind $kind
 * @property string $name
 * @property string|null $description
 * @property ConceptLevel|null $level Nivel actual; nulo si no se ha empezado.
 * @property ConceptLevel $target_level
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['kind', 'name', 'description', 'level', 'target_level'])]
class Concept extends Model
{
    /** @use HasFactory<ConceptFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ConceptKind::class,
            'level' => ConceptLevel::class,
            'target_level' => ConceptLevel::class,
        ];
    }

    /**
     * Completado cuando el nivel alcanza el objetivo. Misma regla que en el avance de las rutas.
     */
    public function isCompleted(): bool
    {
        return $this->level !== null && $this->level->value >= $this->target_level->value;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Conceptos que hay que dominar antes que este.
     *
     * @return BelongsToMany<Concept, $this>
     */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'concept_prerequisites', 'concept_id', 'prerequisite_id');
    }

    /**
     * Conceptos que tienen a este como prerrequisito.
     *
     * @return BelongsToMany<Concept, $this>
     */
    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'concept_prerequisites', 'prerequisite_id', 'concept_id');
    }

    /**
     * @return MorphToMany<\App\Models\Resource, $this>
     */
    public function resources(): MorphToMany
    {
        return $this->morphedByMany(Resource::class, 'conceptable');
    }

    /**
     * @return MorphToMany<Problem, $this>
     */
    public function problems(): MorphToMany
    {
        return $this->morphedByMany(Problem::class, 'conceptable');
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
