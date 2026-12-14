<?php

namespace App\Actions\Paths;

use App\Models\LearningPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderPathItems
{
    /**
     * Reescribe las posiciones a partir de la lista ordenada completa de IDs de item.
     * La lista debe contener exactamente los elementos de la ruta, sin repetir ni faltar.
     *
     * @param  list<int>  $orderedIds
     *
     * @throws ValidationException
     */
    public function handle(LearningPath $path, array $orderedIds): void
    {
        DB::transaction(function () use ($path, $orderedIds): void {
            LearningPath::whereKey($path->id)->lockForUpdate()->first();

            /** @var list<int> $current */
            $current = $path->items()->pluck('id')->map(intval(...))->all();

            $expected = $current;
            $given = $orderedIds;
            sort($expected);
            sort($given);

            if ($expected !== $given) {
                throw ValidationException::withMessages(['ids' => 'La lista debe contener todos los elementos de la ruta, sin repetir.']);
            }

            foreach ($orderedIds as $index => $id) {
                $path->items()->whereKey($id)->update(['position' => $index + 1]);
            }
        });
    }
}
