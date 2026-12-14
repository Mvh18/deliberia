<?php

namespace App\Actions\Concepts;

use App\Models\Concept;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddPrerequisite
{
    /**
     * Indica que `$concept` requiere `$prerequisite`.
     *
     * Rechaza la relación si el prerrequisito es el propio concepto o si crearía un ciclo
     * (es decir, si `$concept` ya es alcanzable desde `$prerequisite` siguiendo prerrequisitos).
     * La comprobación y la inserción van en una transacción serializada por usuario para que
     * dos altas simultáneas no puedan cerrar un ciclo entre las dos.
     *
     * @throws ValidationException
     */
    public function handle(Concept $concept, Concept $prerequisite): void
    {
        if ($concept->user_id !== $prerequisite->user_id) {
            throw ValidationException::withMessages(['prerequisite_id' => 'El prerrequisito no existe.']);
        }

        if ($concept->is($prerequisite)) {
            throw ValidationException::withMessages(['prerequisite_id' => 'Un concepto no puede ser prerrequisito de sí mismo.']);
        }

        DB::transaction(function () use ($concept, $prerequisite): void {
            DB::select('SELECT pg_advisory_xact_lock(?)', [$concept->user_id]);

            if ($this->wouldCreateCycle($concept, $prerequisite)) {
                throw ValidationException::withMessages([
                    'prerequisite_id' => "Crearía un ciclo: «{$prerequisite->name}» ya depende, directa o indirectamente, de «{$concept->name}».",
                ]);
            }

            $concept->prerequisites()->syncWithoutDetaching([$prerequisite->id]);
        });
    }

    /**
     * ¿Es `$concept` alcanzable desde `$prerequisite` siguiendo prerrequisitos?
     */
    private function wouldCreateCycle(Concept $concept, Concept $prerequisite): bool
    {
        $rows = DB::select(
            'WITH RECURSIVE chain(id) AS (
                SELECT prerequisite_id FROM concept_prerequisites WHERE concept_id = ?
                UNION
                SELECT cp.prerequisite_id FROM concept_prerequisites cp JOIN chain ON cp.concept_id = chain.id
            )
            SELECT 1 FROM chain WHERE id = ? LIMIT 1',
            [$prerequisite->id, $concept->id],
        );

        return $rows !== [];
    }
}
