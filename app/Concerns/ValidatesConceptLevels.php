<?php

namespace App\Concerns;

use App\Enums\ConceptLevel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Nivel actual y objetivo en los formularios de conceptos.
 */
trait ValidatesConceptLevels
{
    protected function prepareForValidation(): void
    {
        // El selector no admite un valor vacío: "none" significa sin empezar.
        if ($this->input('level') === 'none') {
            $this->merge(['level' => null]);
        }
    }

    /**
     * Un campo ausente conserva su valor (o el valor por defecto en un alta); un objetivo vacío es un error.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function levelRules(): array
    {
        return [
            'level' => ['nullable', 'integer', Rule::enum(ConceptLevel::class)],
            'target_level' => ['sometimes', 'required', 'integer', Rule::enum(ConceptLevel::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function levelMessages(): array
    {
        return [
            'level.*' => 'Elige un nivel de la lista.',
            'target_level.*' => 'Elige un objetivo de la lista.',
        ];
    }
}
