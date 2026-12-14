<?php

namespace App\Http\Requests\Resources;

use App\Concerns\ValidatesConceptIds;
use App\Enums\ResourceType;
use App\Rules\SupportedVideoUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreResourceRequest extends FormRequest
{
    use ValidatesConceptIds;

    public function isVideo(): bool
    {
        return $this->input('type') === ResourceType::Video->value;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareConceptIds();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'type' => ['required', Rule::enum(ResourceType::class)],
            ...$this->conceptIdRules(),
        ];

        if ($this->isVideo()) {
            return $rules + [
                'url' => ['required', 'string', 'max:2048', new SupportedVideoUrl],
            ];
        }

        // Artículos y cursos: cualquier URL https. El sistema nunca las consulta.
        return $rules + [
            'url' => ['required', 'string', 'max:2048', 'url:https'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:4000000'],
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
