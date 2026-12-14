<?php

namespace App\Http\Requests\Notes;

use App\Models\Note;
use App\Models\Problem;
use App\Models\Resource;

class UpdateNoteRequest extends StoreNoteRequest
{
    protected function notable(): Resource|Problem|null
    {
        /** @var Note $note */
        $note = $this->route('note');
        $notable = $note->notable;

        return $notable instanceof Resource || $notable instanceof Problem ? $notable : null;
    }

    public function authorize(): bool
    {
        /** @var Note $note */
        $note = $this->route('note');

        return $this->user()?->can('update', $note) ?? false;
    }
}
