<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Los conceptos existentes quedan sin empezar (level nulo) y con objetivo 3 (Aplico).
        Schema::table('concepts', function (Blueprint $table) {
            $table->smallInteger('level')->nullable();
            $table->smallInteger('target_level')->default(3);
        });

        DB::statement('ALTER TABLE concepts ADD CONSTRAINT concepts_level_check CHECK (level IS NULL OR level BETWEEN 1 AND 4)');
        DB::statement('ALTER TABLE concepts ADD CONSTRAINT concepts_target_level_check CHECK (target_level BETWEEN 1 AND 4)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE concepts DROP CONSTRAINT concepts_target_level_check');
        DB::statement('ALTER TABLE concepts DROP CONSTRAINT concepts_level_check');

        Schema::table('concepts', function (Blueprint $table) {
            $table->dropColumn(['level', 'target_level']);
        });
    }
};
