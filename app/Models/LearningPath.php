<?php

namespace App\Models;

use Database\Factories\LearningPathFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Secuencia ordenada de recursos, problemas y conceptos.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $description
 * @property int|null $items_count
 * @property int|null $completed_items_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description'])]
class LearningPath extends Model
{
    /** @use HasFactory<LearningPathFactory> */
    use HasFactory;

    /**
     * Un elemento está completado si es un recurso `completed`, un problema con algún intento
     * `solved` o un concepto cuyo nivel alcanza su objetivo (`Concept::isCompleted`). Se calcula siempre en consulta: no hay contador guardado.
     */
    private const COMPLETED_ITEM = "(learning_path_items.item_type = 'resource' and exists (select 1 from resources where resources.id = learning_path_items.item_id and resources.status = 'completed'))
        or (learning_path_items.item_type = 'problem' and exists (select 1 from attempts where attempts.problem_id = learning_path_items.item_id and attempts.result = 'solved'))
        or (learning_path_items.item_type = 'concept' and exists (select 1 from concepts where concepts.id = learning_path_items.item_id and concepts.level is not null and concepts.level >= concepts.target_level))";

    /**
     * Añade `items_count` y `completed_items_count`.
     *
     * @param  Builder<LearningPath>  $query
     */
    public function scopeWithProgress(Builder $query): void
    {
        $query->withCount([
            'items',
            'items as completed_items_count' => fn (Builder $items) => $items->whereRaw('('.self::COMPLETED_ITEM.')'),
        ]);
    }

    /**
     * Porcentaje de avance (0 si la ruta está vacía). Requiere `scopeWithProgress`.
     */
    public function progressPercent(): int
    {
        $total = (int) $this->items_count;

        return $total === 0 ? 0 : (int) floor(((int) $this->completed_items_count) * 100 / $total);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<LearningPathItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LearningPathItem::class)->orderBy('position')->orderBy('id');
    }
}
