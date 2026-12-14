<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_paths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });

        // Polimórfica (recurso o problema): sin clave foránea sobre el elemento,
        // por eso borrar un recurso o problema limpia sus items en la misma transacción.
        Schema::create('learning_path_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_path_id')->constrained()->cascadeOnDelete();
            $table->string('item_type');
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->unique(['learning_path_id', 'item_type', 'item_id']);
            $table->index(['learning_path_id', 'position']);
            $table->index(['item_type', 'item_id']);
        });

        DB::statement("ALTER TABLE learning_path_items ADD CONSTRAINT learning_path_items_item_type_check CHECK (item_type IN ('resource', 'problem'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_path_items');
        Schema::dropIfExists('learning_paths');
    }
};
