<?php

namespace App\Models;

use App\Enums\AttemptResult;
use Database\Factories\AttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Intento de resolver un problema, con su diario de solución.
 *
 * El código del diario es solo texto: nunca se ejecuta.
 *
 * @property int $id
 * @property int $problem_id
 * @property AttemptResult $result
 * @property int $duration_minutes
 * @property int $self_rating
 * @property bool $used_hint
 * @property string $language
 * @property Carbon $attempted_at
 * @property string|null $approach
 * @property string|null $time_complexity
 * @property string|null $space_complexity
 * @property int|null $pattern_id
 * @property string|null $mistakes
 * @property string|null $code
 */
#[Fillable(['result', 'duration_minutes', 'self_rating', 'used_hint', 'language', 'attempted_at', 'approach', 'time_complexity', 'space_complexity', 'pattern_id', 'mistakes', 'code'])]
class Attempt extends Model
{
    /** @use HasFactory<AttemptFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => AttemptResult::class,
            'duration_minutes' => 'integer',
            'self_rating' => 'integer',
            'used_hint' => 'boolean',
            'attempted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Problem, $this>
     */
    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    /**
     * @return BelongsTo<Concept, $this>
     */
    public function pattern(): BelongsTo
    {
        return $this->belongsTo(Concept::class, 'pattern_id');
    }
}
