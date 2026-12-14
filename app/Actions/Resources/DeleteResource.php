<?php

namespace App\Actions\Resources;

use App\Models\Resource;
use Illuminate\Support\Facades\DB;

class DeleteResource
{
    /**
     * Borra el recurso y, en la misma transacción, todo lo que cuelga de él de forma
     * polimórfica (sin clave foránea): conceptables, elementos de rutas y notas.
     * Cada grupo que añade una de esas tablas añade aquí su limpieza.
     */
    public function handle(Resource $resource): void
    {
        DB::transaction(function () use ($resource): void {
            $resource->concepts()->detach();
            $resource->pathItems()->delete();
            $resource->notes()->delete();
            $resource->delete();
        });
    }
}
