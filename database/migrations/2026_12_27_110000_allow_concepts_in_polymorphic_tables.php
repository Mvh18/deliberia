<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceChecks("'resource', 'problem', 'concept'");
    }

    /**
     * Nunca borra datos en silencio: si hay filas de conceptos, se detiene antes de tocar nada.
     */
    public function down(): void
    {
        $items = DB::table('learning_path_items')->where('item_type', 'concept')->count();
        $notes = DB::table('notes')->where('notable_type', 'concept')->count();

        if ($items + $notes > 0) {
            throw new RuntimeException(
                "No se puede revertir: hay {$items} elementos de ruta y {$notes} notas de conceptos. Bórralos antes de repetir el rollback."
            );
        }

        $this->replaceChecks("'resource', 'problem'");
    }

    private function replaceChecks(string $types): void
    {
        DB::statement('ALTER TABLE learning_path_items DROP CONSTRAINT learning_path_items_item_type_check');
        DB::statement("ALTER TABLE learning_path_items ADD CONSTRAINT learning_path_items_item_type_check CHECK (item_type IN ({$types}))");
        DB::statement('ALTER TABLE notes DROP CONSTRAINT notes_notable_type_check');
        DB::statement("ALTER TABLE notes ADD CONSTRAINT notes_notable_type_check CHECK (notable_type IN ({$types}))");
    }
};
