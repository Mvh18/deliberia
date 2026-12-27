<?php

namespace App\Actions\Concepts;

use App\Models\Concept;
use Illuminate\Support\Facades\DB;

class DeleteConcept
{
    /**
     * Borra el concepto y, en la misma transacción, lo que cuelga de él sin clave foránea
     * (elementos de rutas y notas). Las claves foráneas cubren el resto: prerrequisitos y
     * asociaciones caen en cascada, y los intentos que lo tenían como patrón quedan sin él.
     */
    public function handle(Concept $concept): void
    {
        DB::transaction(function () use ($concept): void {
            $concept->pathItems()->delete();
            $concept->notes()->delete();
            $concept->delete();
        });
    }
}
