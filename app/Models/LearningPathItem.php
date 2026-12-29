<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Elemento (recurso, problema o concepto) de una ruta, en una posición.
 *
 * @property int $id
 * @property int $learning_path_id
 * @property string $item_type
 * @property int $item_id
 * @property int $position
 */
#[Fillable(['position'])]
class LearningPathItem extends Model
{
    /**
     * @return BelongsTo<LearningPath, $this>
     */
    public function learningPath(): BelongsTo
    {
        return $this->belongsTo(LearningPath::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function item(): MorphTo
    {
        return $this->morphTo();
    }
}
