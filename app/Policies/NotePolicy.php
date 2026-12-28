<?php

namespace App\Policies;

use App\Models\Concept;
use App\Models\Note;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;

class NotePolicy
{
    public function update(User $user, Note $note): bool
    {
        return $this->owns($user, $note);
    }

    public function delete(User $user, Note $note): bool
    {
        return $this->owns($user, $note);
    }

    /**
     * Una nota es de quien posee el recurso, problema o concepto al que está asociada.
     */
    private function owns(User $user, Note $note): bool
    {
        $notable = $note->notable;

        return ($notable instanceof Resource || $notable instanceof Problem || $notable instanceof Concept) && $notable->user_id === $user->id;
    }
}
