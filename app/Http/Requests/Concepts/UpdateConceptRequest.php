<?php

namespace App\Http\Requests\Concepts;

use App\Concerns\ValidatesConceptLevels;
use App\Enums\ConceptKind;
use App\Models\Concept;
use App\Models\User;
use App\Rules\UniqueConceptName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConceptRequest extends FormRequest
{
    use ValidatesConceptLevels;

    /**
     * Se autoriza antes de validar: un usuario ajeno recibe 403, no errores de validación.
     */
    public function authorize(): bool
    {
        /** @var Concept $concept */
        $concept = $this->route('concept');

        return $this->user()?->can('update', $concept) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        /** @var Concept $concept */
        $concept = $this->route('concept');

        return [
            'kind' => ['required', Rule::enum(ConceptKind::class)],
            'name' => ['required', 'string', 'max:120', new UniqueConceptName($user, $concept->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            ...$this->levelRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->levelMessages();
    }
}
