<?php

namespace App\Http\Requests\Paths;

use App\Models\LearningPath;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddPathItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var LearningPath $path */
        $path = $this->route('learning_path');

        return $this->user()?->can('update', $path) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $itemId = ['required', 'integer'];

        // Con un tipo desconocido no hay tabla que consultar: el error lo da la regla de item_type.
        $table = match ($this->input('item_type')) {
            'resource' => 'resources',
            'problem' => 'problems',
            'concept' => 'concepts',
            default => null,
        };

        if ($table !== null) {
            $itemId[] = Rule::exists($table, 'id')->where('user_id', $this->user()?->id);
        }

        return [
            'item_type' => ['required', Rule::in(['resource', 'problem', 'concept'])],
            'item_id' => $itemId,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['item_id.exists' => 'El elemento no existe.'];
    }
}
