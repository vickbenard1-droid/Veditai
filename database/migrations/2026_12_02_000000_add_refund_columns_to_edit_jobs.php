<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('edit_jobs', function (Blueprint $t) {
            $t->boolean('agent_finished')->default(false); // the AI reached its "finish" step
            $t->boolean('refunded')->default(false);
            $t->string('fail_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('edit_jobs', function (Blueprint $t) {
            $t->dropColumn(['agent_finished', 'refunded', 'fail_reason']);
        });
    }
};
