<?php

namespace App\Http\Requests\Paths;

use App\Models\LearningPath;

class UpdatePathRequest extends StorePathRequest
{
    public function authorize(): bool
    {
        /** @var LearningPath $path */
        $path = $this->route('learning_path');

        return $this->user()?->can('update', $path) ?? false;
    }
}
