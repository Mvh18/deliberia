<?php

namespace App\Http\Requests\Notes;

use App\Enums\ResourceType;
use App\Models\Concept;
use App\Models\Problem;
use App\Models\Resource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

class StoreNoteRequest extends FormRequest
{
    /**
     * Recurso, problema o concepto sobre el que se escribe la nota.
     */
    protected function notable(): Resource|Problem|Concept|null
    {
        $notable = $this->route('resource') ?? $this->route('problem') ?? $this->route('concept');

        return $notable instanceof Resource || $notable instanceof Problem || $notable instanceof Concept ? $notable : null;
    }

    /**
     * Se autoriza antes de validar: un usuario ajeno recibe 403, no errores de validación.
     */
    public function authorize(): bool
    {
        $notable = $this->notable();

        return $notable instanceof Model && $notable->user_id === $this->user()?->id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $notable = $this->notable();
        $isVideo = $notable instanceof Resource && $notable->type === ResourceType::Video;

        return [
            'body' => ['required', 'string', 'max:5000'],
            // Solo los videos tienen segundos; en el resto el campo se rechaza si trae valor.
            'timestamp_seconds' => $isVideo
                ? ['nullable', 'integer', 'min:0', 'max:4000000']
                : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['timestamp_seconds.prohibited' => 'Solo las notas de un video admiten marca de tiempo.'];
    }
}
