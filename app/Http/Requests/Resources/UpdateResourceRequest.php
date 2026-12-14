<?php

namespace App\Http\Requests\Resources;

use App\Concerns\ValidatesConceptIds;
use App\Enums\ResourceStatus;
use App\Enums\ResourceType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateResourceRequest extends FormRequest
{
    use ValidatesConceptIds;

    protected function prepareForValidation(): void
    {
        $this->prepareConceptIds();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->conceptIdMessages();
    }

    /**
     * Se autoriza antes de validar: un usuario ajeno recibe 403, no errores de validación.
     */
    public function authorize(): bool
    {
        /** @var \App\Models\Resource $resource */
        $resource = $this->route('resource');

        return $this->user()?->can('update', $resource) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var \App\Models\Resource $resource */
        $resource = $this->route('resource');

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:4000000'],
            'thumbnail_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'status' => ['required', Rule::enum(ResourceStatus::class)],
            ...$this->conceptIdRules(),
        ];

        // La URL de un video es su identidad (ID de YouTube): no se edita.
        if ($resource->type !== ResourceType::Video) {
            $rules['url'] = ['required', 'string', 'max:2048', 'url:https'];
        }

        return $rules;
    }
}
