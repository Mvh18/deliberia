<?php

namespace App\Actions\Users;

use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteUser
{
    /**
     * Borra la cuenta y, en la misma transacción, sus notas: son polimórficas (sin clave
     * foránea) y no caen en cascada. El resto de tablas del usuario sí lo hace.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            Note::query()
                ->where(fn ($query) => $query
                    ->where('notable_type', 'resource')
                    ->whereIn('notable_id', $user->resources()->select('id')))
                ->orWhere(fn ($query) => $query
                    ->where('notable_type', 'problem')
                    ->whereIn('notable_id', $user->problems()->select('id')))
                ->orWhere(fn ($query) => $query
                    ->where('notable_type', 'concept')
                    ->whereIn('notable_id', $user->concepts()->select('id')))
                ->delete();

            $user->delete();
        });
    }
}
