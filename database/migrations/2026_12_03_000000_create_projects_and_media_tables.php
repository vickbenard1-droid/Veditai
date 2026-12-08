<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name')->default('Untitled Project');
            $t->string('aspect_ratio')->default('16:9'); // '16:9', '9:16', '1:1'
            $t->json('timeline_state')->nullable();
            $t->string('status')->default('draft');       // 'draft', 'rendering', 'completed'
            $t->timestamps();
            $t->index('user_id');
        });

        Schema::create('media_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $t->enum('type', ['video', 'audio'])->default('video');
            $t->string('name');
            $t->string('file_path');
            $t->unsignedBigInteger('file_size')->default(0);
            $t->float('duration')->default(0);
            $t->string('mime_type')->nullable();
            $t->string('thumbnail_path')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
        Schema::dropIfExists('projects');
    }
};
