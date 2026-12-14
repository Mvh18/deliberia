<?php

namespace App\Http\Requests\Problems;

use App\Concerns\ValidatesConceptIds;
use App\Enums\Difficulty;
use App\Models\Problem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProblemRequest extends FormRequest
{
    use ValidatesConceptIds;

    protected function prepareForValidation(): void
    {
        // El selector no admite un valor vacío: "none" significa sin dificultad.
        if ($this->input('difficulty') === 'none') {
            $this->merge(['difficulty' => null]);
        }

        $this->prepareConceptIds();
    }

    /**
     * Se autoriza antes de validar: un usuario ajeno recibe 403, no errores de validación.
     */
    public function authorize(): bool
    {
        /** @var Problem $problem */
        $problem = $this->route('problem');

        return $this->user()?->can('update', $problem) ?? false;
    }

    /**
     * La URL, la plataforma y el slug son la identidad del problema: no se editan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            'is_paid_only' => ['required', 'boolean'],
            ...$this->conceptIdRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->conceptIdMessages();
    }
}
