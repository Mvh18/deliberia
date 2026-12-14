<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Polimórfica (recurso o problema): sin clave foránea sobre el elemento,
        // por eso borrar un recurso o problema limpia sus notas en la misma transacción.
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->string('notable_type');
            $table->unsignedBigInteger('notable_id');
            $table->text('body');
            $table->unsignedInteger('timestamp_seconds')->nullable();
            $table->timestamps();

            $table->index(['notable_type', 'notable_id']);
        });

        DB::statement("ALTER TABLE notes ADD CONSTRAINT notes_notable_type_check CHECK (notable_type IN ('resource', 'problem'))");
        DB::statement('ALTER TABLE notes ADD CONSTRAINT notes_timestamp_seconds_check CHECK (timestamp_seconds IS NULL OR timestamp_seconds >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
