<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concepts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'kind']);
        });

        DB::statement("ALTER TABLE concepts ADD CONSTRAINT concepts_kind_check CHECK (kind IN ('concept', 'pattern'))");
        // El nombre es único por usuario sin distinguir mayúsculas.
        DB::statement('CREATE UNIQUE INDEX concepts_user_id_lower_name_unique ON concepts (user_id, lower(name))');

        Schema::create('concept_prerequisites', function (Blueprint $table) {
            $table->foreignId('concept_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prerequisite_id')->references('id')->on('concepts')->cascadeOnDelete();

            $table->primary(['concept_id', 'prerequisite_id']);
            $table->index('prerequisite_id');
        });

        DB::statement('ALTER TABLE concept_prerequisites ADD CONSTRAINT concept_prerequisites_not_self_check CHECK (concept_id <> prerequisite_id)');

        // Polimórfica (recursos y, más adelante, problemas): sin FK al elemento destino.
        Schema::create('conceptables', function (Blueprint $table) {
            $table->foreignId('concept_id')->constrained()->cascadeOnDelete();
            $table->string('conceptable_type');
            $table->unsignedBigInteger('conceptable_id');

            $table->primary(['concept_id', 'conceptable_type', 'conceptable_id']);
            $table->index(['conceptable_type', 'conceptable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conceptables');
        Schema::dropIfExists('concept_prerequisites');
        Schema::dropIfExists('concepts');
    }
};
