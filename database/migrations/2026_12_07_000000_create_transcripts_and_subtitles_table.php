<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transcripts')) {
            Schema::create('transcripts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('media_file_id')->constrained('media_files')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('language', 20)->default('en');
                $table->string('provider', 40)->default('openai_whisper');
                $table->longText('full_text')->nullable();
                $table->json('segments_json')->nullable();
                $table->json('speakers_json')->nullable();
                $table->string('style_preset', 40)->default('clean_minimal');
                $table->json('style_config_json')->nullable();
                $table->string('srt_path')->nullable();
                $table->string('vtt_path')->nullable();
                $table->string('status', 30)->default('completed');
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transcripts');
    }
};
