<?php

namespace App\Policies;

use App\Models\Attempt;
use App\Models\Problem;
use App\Models\User;

class AttemptPolicy
{
    /**
     * Registrar un intento exige ser el dueño del problema.
     */
    public function create(User $user, Problem $problem): bool
    {
        return $problem->user_id === $user->id;
    }

    public function update(User $user, Attempt $attempt): bool
    {
        return $attempt->problem?->user_id === $user->id;
    }

    public function delete(User $user, Attempt $attempt): bool
    {
        return $attempt->problem?->user_id === $user->id;
    }
}
