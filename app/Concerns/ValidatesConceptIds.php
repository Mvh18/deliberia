<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Para los form requests que asocian conceptos (de recursos y, más adelante, de problemas).
 *
 * El formulario envía siempre un `concept_ids[]` vacío para poder distinguir
 * "no tocar los conceptos" (la clave no viene) de "quitar todos" (viene vacía).
 */
trait ValidatesConceptIds
{
    protected function prepareConceptIds(): void
    {
        if ($this->has('concept_ids')) {
            $ids = $this->input('concept_ids');

            $this->merge([
                'concept_ids' => is_array($ids)
                    ? array_values(array_unique(array_filter($ids, fn (mixed $id): bool => $id !== null && $id !== '')))
                    : $ids,
            ]);
        }
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function conceptIdRules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'concept_ids' => ['sometimes', 'array', 'max:50'],
            'concept_ids.*' => ['integer', Rule::exists('concepts', 'id')->where('user_id', $user->id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function conceptIdMessages(): array
    {
        return ['concept_ids.*.exists' => 'Uno de los conceptos no existe.'];
    }
}
