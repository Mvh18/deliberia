<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform');
            $table->string('slug');
            $table->string('url', 2048);
            $table->string('title');
            $table->string('difficulty')->nullable();
            $table->boolean('is_paid_only')->default(false);
            $table->string('metadata_status')->default('pending');
            $table->timestamps();

            $table->unique(['user_id', 'platform', 'slug']);
            $table->index(['user_id', 'difficulty']);
        });

        DB::statement("ALTER TABLE problems ADD CONSTRAINT problems_platform_check CHECK (platform IN ('leetcode'))");
        DB::statement("ALTER TABLE problems ADD CONSTRAINT problems_difficulty_check CHECK (difficulty IS NULL OR difficulty IN ('easy', 'medium', 'hard'))");
        DB::statement("ALTER TABLE problems ADD CONSTRAINT problems_metadata_status_check CHECK (metadata_status IN ('pending', 'fetched', 'failed', 'not_applicable'))");

        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $table->string('result');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedSmallInteger('self_rating');
            $table->boolean('used_hint')->default(false);
            $table->string('language', 50);
            $table->timestamp('attempted_at');

            // Diario de la solución (relación 1:1 con el intento).
            $table->string('approach')->nullable();
            $table->string('time_complexity', 100)->nullable();
            $table->string('space_complexity', 100)->nullable();
            $table->foreignId('pattern_id')->nullable()->constrained('concepts')->nullOnDelete();
            $table->text('mistakes')->nullable();
            $table->text('code')->nullable();
            $table->timestamps();

            $table->index(['problem_id', 'attempted_at']);
        });

        DB::statement("ALTER TABLE attempts ADD CONSTRAINT attempts_result_check CHECK (result IN ('solved', 'partial', 'failed'))");
        DB::statement('ALTER TABLE attempts ADD CONSTRAINT attempts_self_rating_check CHECK (self_rating BETWEEN 1 AND 4)');
    }

    public function down(): void
    {
        Schema::dropIfExists('attempts');
        Schema::dropIfExists('problems');
    }
};
