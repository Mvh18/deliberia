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
        $table = $this->input('item_type') === 'problem' ? 'problems' : 'resources';

        return [
            'item_type' => ['required', Rule::in(['resource', 'problem'])],
            'item_id' => ['required', 'integer', Rule::exists($table, 'id')->where('user_id', $this->user()?->id)],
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
