<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('url', 2048);
            $table->string('youtube_video_id', 11)->nullable();
            $table->string('title');
            $table->string('author')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('thumbnail_url', 2048)->nullable();
            $table->string('status')->default('pending');
            $table->string('metadata_status')->default('not_applicable');
            $table->timestamps();

            $table->unique(['user_id', 'youtube_video_id']);
            $table->index(['user_id', 'type', 'status']);
        });

        DB::statement("ALTER TABLE resources ADD CONSTRAINT resources_type_check CHECK (type IN ('video', 'article', 'course'))");
        DB::statement("ALTER TABLE resources ADD CONSTRAINT resources_status_check CHECK (status IN ('pending', 'in_progress', 'completed'))");
        DB::statement("ALTER TABLE resources ADD CONSTRAINT resources_metadata_status_check CHECK (metadata_status IN ('pending', 'fetched', 'failed', 'not_applicable'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('resources');
    }
};
