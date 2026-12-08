<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_editorial_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('preferred_profile', 40)->nullable();
            $t->string('cut_intensity', 24)->nullable(); // conservative, balanced, aggressive
            $t->string('caption_style', 40)->nullable();
            $t->string('graphics_style', 40)->nullable();
            $t->string('music_mood', 60)->nullable();
            $t->string('color_preset', 40)->nullable();
            $t->string('aspect_ratio', 16)->nullable();
            $t->decimal('confidence', 4, 3)->default(1.000);
            $t->string('source', 40)->default('explicit_setting'); // explicit_setting, approved_suggestion
            $t->json('custom_rules_json')->nullable();
            $t->timestamps();
        });

        Schema::create('editorial_feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->string('preference_key', 60);
            $t->string('preference_value', 120);
            $t->string('event_type', 40); // manual_override, suggestion_accepted, suggestion_rejected
            $t->timestamps();
            $t->index(['user_id', 'preference_key', 'preference_value'], 'editorial_fb_pattern_idx');
        });

        Schema::create('worker_render_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('job_uuid', 64)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('project_id')->index();
            $t->string('idempotency_key', 100);
            $t->string('processing_type', 40)->default('master_export');
            $t->string('timeline_fingerprint', 128);
            $t->json('render_config_json');
            $t->unsignedTinyInteger('priority')->default(5);
            $t->string('status', 24)->default('queued'); // pending, queued, claimed, downloading, processing, validating, uploading, completed, failed, cancelled, retrying
            $t->unsignedTinyInteger('progress_percent')->default(0);
            $t->string('current_stage', 120)->default('Queued for worker');
            $t->string('worker_id', 80)->nullable()->index();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->unsignedTinyInteger('max_attempts')->default(3);
            $t->json('output_meta_json')->nullable();
            $t->string('error_message', 500)->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();

            $t->unique(['user_id', 'idempotency_key'], 'worker_jobs_user_idemp_unique');
            $t->index(['status', 'priority', 'created_at'], 'worker_jobs_poll_idx');
        });

        Schema::create('worker_health_heartbeats', function (Blueprint $t) {
            $t->id();
            $t->string('worker_id', 80)->unique();
            $t->decimal('cpu_percent', 5, 2)->default(0);
            $t->decimal('ram_percent', 5, 2)->default(0);
            $t->decimal('disk_free_gb', 8, 2)->default(0);
            $t->unsignedInteger('active_jobs')->default(0);
            $t->unsignedInteger('max_concurrent_jobs')->default(1);
            $t->timestamp('last_seen_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_health_heartbeats');
        Schema::dropIfExists('worker_render_jobs');
        Schema::dropIfExists('editorial_feedback');
        Schema::dropIfExists('user_editorial_preferences');
    }
};
