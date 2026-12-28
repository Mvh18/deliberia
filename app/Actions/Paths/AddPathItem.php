<?php

namespace App\Actions\Paths;

use App\Models\Concept;
use App\Models\LearningPath;
use App\Models\LearningPathItem;
use App\Models\Problem;
use App\Models\Resource;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddPathItem
{
    /**
     * Añade un recurso, problema o concepto propio al final de la ruta. Si ya estaba, devuelve el
     * existente sin duplicarlo ni moverlo.
     *
     * @throws ValidationException si el elemento es de otro usuario
     */
    public function handle(LearningPath $path, Resource|Problem|Concept $item): LearningPathItem
    {
        if ($item->user_id !== $path->user_id) {
            throw ValidationException::withMessages(['item_id' => 'El elemento no existe.']);
        }

        return DB::transaction(function () use ($path, $item): LearningPathItem {
            // Bloquea la ruta para que dos altas simultáneas no reciban la misma posición.
            LearningPath::whereKey($path->id)->lockForUpdate()->first();

            $existing = $path->items()->where('item_type', $item->getMorphClass())->where('item_id', $item->getKey())->first();

            if ($existing !== null) {
                return $existing;
            }

            $position = ((int) $path->items()->max('position')) + 1;

            $pathItem = new LearningPathItem(['position' => $position]);
            $pathItem->item()->associate($item);
            $path->items()->save($pathItem);

            return $pathItem;
        });
    }
}
