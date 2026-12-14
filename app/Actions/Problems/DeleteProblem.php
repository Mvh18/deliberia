<?php

namespace App\Actions\Problems;

use App\Models\Problem;
use Illuminate\Support\Facades\DB;

class DeleteProblem
{
    /**
     * Borra el problema y, en la misma transacción, lo que cuelga de él sin clave foránea
     * (conceptables). Sus intentos caen por la clave foránea con cascada.
     * Cada grupo que añade una tabla polimórfica añade aquí su limpieza.
     */
    public function handle(Problem $problem): void
    {
        DB::transaction(function () use ($problem): void {
            $problem->concepts()->detach();
            $problem->pathItems()->delete();
            $problem->notes()->delete();
            $problem->delete();
        });
    }
}
