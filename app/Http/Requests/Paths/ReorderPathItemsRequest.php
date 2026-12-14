<?php

namespace App\Http\Requests\Paths;

use App\Models\LearningPath;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReorderPathItemsRequest extends FormRequest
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
        return [
            'ids' => ['required', 'array', 'max:1000'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }
}
