<?php

namespace App\Policies;

use App\Models\LearningPath;
use App\Models\User;

class LearningPathPolicy
{
    public function view(User $user, LearningPath $path): bool
    {
        return $path->user_id === $user->id;
    }

    public function update(User $user, LearningPath $path): bool
    {
        return $path->user_id === $user->id;
    }

    public function delete(User $user, LearningPath $path): bool
    {
        return $path->user_id === $user->id;
    }
}
