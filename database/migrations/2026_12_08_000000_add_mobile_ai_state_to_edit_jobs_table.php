<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('edit_jobs', function (Blueprint $t) {
            if (!Schema::hasColumn('edit_jobs', 'project_id')) {
                $t->unsignedBigInteger('project_id')->nullable()->index();
            }
            if (!Schema::hasColumn('edit_jobs', 'request_id')) {
                $t->string('request_id', 100)->nullable();
            }
            if (!Schema::hasColumn('edit_jobs', 'stage')) {
                $t->string('stage', 40)->nullable();
            }
            if (!Schema::hasColumn('edit_jobs', 'stage_message')) {
                $t->string('stage_message', 255)->nullable();
            }
            if (!Schema::hasColumn('edit_jobs', 'credits_charged')) {
                $t->unsignedInteger('credits_charged')->nullable();
            }
            if (!Schema::hasColumn('edit_jobs', 'edit_plan')) {
                $t->json('edit_plan')->nullable();
            }

            $t->unique(['user_id', 'request_id'], 'edit_jobs_user_request_unique');
        });
    }

    public function down(): void
    {
        Schema::table('edit_jobs', function (Blueprint $t) {
            $t->dropUnique('edit_jobs_user_request_unique');
            $t->dropIndex(['project_id']);
            $t->dropColumn([
                'project_id',
                'request_id',
                'stage',
                'stage_message',
                'credits_charged',
                'edit_plan',
            ]);
        });
    }
};
