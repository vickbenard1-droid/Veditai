<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('video_analyses')) {
            Schema::create('video_analyses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('media_file_id')->constrained('media_files')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->float('duration')->default(0);
                $table->integer('width')->default(0);
                $table->integer('height')->default(0);
                $table->float('fps')->default(0);
                $table->string('video_codec', 50)->nullable();
                $table->string('audio_codec', 50)->nullable();
                $table->bigInteger('bitrate')->default(0);
                $table->json('scenes_json')->nullable();
                $table->json('silences_json')->nullable();
                $table->json('black_frames_json')->nullable();
                $table->json('speech_segments_json')->nullable();
                $table->string('status', 30)->default('completed');
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('project_exports')) {
            Schema::create('project_exports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('edit_job_id')->nullable()->constrained('edit_jobs')->nullOnDelete();
                $table->string('preset', 50)->default('youtube');
                $table->string('aspect_ratio', 20)->default('16:9');
                $table->integer('width')->default(1920);
                $table->integer('height')->default(1080);
                $table->string('file_path')->nullable();
                $table->bigInteger('file_size')->default(0);
                $table->float('duration')->default(0);
                $table->string('subtitle_srt_path')->nullable();
                $table->string('subtitle_vtt_path')->nullable();
                $table->json('edit_plan_json')->nullable();
                $table->json('publishing_meta_json')->nullable();
                $table->string('status', 30)->default('pending');
                $table->integer('progress_percent')->default(0);
                $table->string('current_stage', 100)->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_exports');
        Schema::dropIfExists('video_analyses');
    }
};
