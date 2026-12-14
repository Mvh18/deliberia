<?php

namespace App\Http\Requests\Attempts;

use App\Enums\AttemptResult;
use App\Models\Attempt;
use App\Models\Problem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttemptRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // El selector de patrón no admite un valor vacío: "none" significa sin patrón.
        if ($this->input('pattern_id') === 'none') {
            $this->merge(['pattern_id' => null]);
        }
    }

    /**
     * Se autoriza antes de validar: un usuario ajeno recibe 403, no errores de validación.
     */
    public function authorize(): bool
    {
        /** @var Problem $problem */
        $problem = $this->route('problem');

        return $this->user()?->can('create', [Attempt::class, $problem]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'result' => ['required', Rule::enum(AttemptResult::class)],
            'duration_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'self_rating' => ['required', 'integer', 'between:1,4'],
            'used_hint' => ['required', 'boolean'],
            'language' => ['required', 'string', 'max:50'],
            'attempted_at' => ['nullable', 'date'],
            'approach' => ['nullable', 'string', 'max:500'],
            'time_complexity' => ['nullable', 'string', 'max:100'],
            'space_complexity' => ['nullable', 'string', 'max:100'],
            // El patrón reconocido es un concepto de tipo `pattern` del propio usuario.
            'pattern_id' => ['nullable', 'integer', Rule::exists('concepts', 'id')->where('user_id', $userId)->where('kind', 'pattern')],
            'mistakes' => ['nullable', 'string', 'max:5000'],
            'code' => ['nullable', 'string', 'max:20000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'self_rating.between' => 'La autoevaluación debe ir de 1 a 4.',
            'pattern_id.exists' => 'El patrón debe ser uno de tus conceptos de tipo patrón.',
        ];
    }
}
