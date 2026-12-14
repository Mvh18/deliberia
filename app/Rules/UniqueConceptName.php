<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * El nombre de un concepto es único por usuario sin distinguir mayúsculas
 * (mismo criterio que el índice `lower(name)` de la base de datos).
 */
class UniqueConceptName implements ValidationRule
{
    public function __construct(private readonly User $user, private readonly ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $exists = $this->user->concepts()
            ->whereRaw('lower(name) = lower(?)', [trim($value)])
            ->when($this->ignoreId, fn ($query) => $query->whereKeyNot($this->ignoreId))
            ->exists();

        if ($exists) {
            $fail('Ya tienes un concepto con ese nombre.');
        }
    }
}
