<?php

namespace App\Http\Requests\Problems;

use App\Concerns\ValidatesConceptIds;
use App\Rules\SupportedProblemUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProblemRequest extends FormRequest
{
    use ValidatesConceptIds;

    protected function prepareForValidation(): void
    {
        $this->prepareConceptIds();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:2048', new SupportedProblemUrl],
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
