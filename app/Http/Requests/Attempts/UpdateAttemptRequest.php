<?php

namespace App\Http\Requests\Attempts;

use App\Models\Attempt;

class UpdateAttemptRequest extends StoreAttemptRequest
{
    public function authorize(): bool
    {
        /** @var Attempt $attempt */
        $attempt = $this->route('attempt');

        return $this->user()?->can('update', $attempt) ?? false;
    }
}
