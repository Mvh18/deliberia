<?php

namespace App\Policies;

use App\Models\Problem;
use App\Models\User;

class ProblemPolicy
{
    public function view(User $user, Problem $problem): bool
    {
        return $problem->user_id === $user->id;
    }

    public function update(User $user, Problem $problem): bool
    {
        return $problem->user_id === $user->id;
    }

    public function delete(User $user, Problem $problem): bool
    {
        return $problem->user_id === $user->id;
    }
}
