<?php

namespace App\Http\Requests\Concepts;

use App\Concerns\ValidatesConceptLevels;
use App\Enums\ConceptKind;
use App\Models\User;
use App\Rules\UniqueConceptName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConceptRequest extends FormRequest
{
    use ValidatesConceptLevels;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'kind' => ['required', Rule::enum(ConceptKind::class)],
            'name' => ['required', 'string', 'max:120', new UniqueConceptName($user)],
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
