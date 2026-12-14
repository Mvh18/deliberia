<?php

namespace App\Http\Requests\Concepts;

use App\Models\Concept;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddPrerequisiteRequest extends FormRequest
{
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

        return [
            'prerequisite_id' => ['required', 'integer', Rule::exists('concepts', 'id')->where('user_id', $user->id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['prerequisite_id.exists' => 'El prerrequisito no existe.'];
    }
}
