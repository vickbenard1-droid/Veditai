<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rewarded_ad_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('uuid', 64)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('provider', 32)->default('admob');
            $t->string('platform', 16); // android, ios
            $t->string('ad_unit_id', 120);
            $t->unsignedInteger('reward_amount')->default(1);
            $t->string('custom_data_hash', 128);
            $t->string('status', 32)->default('created'); // created, ad_started, client_completed, verification_pending, verified, rewarded, failed, expired, rejected
            $t->timestamp('expires_at');
            $t->timestamp('client_completed_at')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamp('rewarded_at')->nullable();
            $t->timestamps();

            $t->index(['user_id', 'status', 'created_at'], 'rewarded_sessions_user_status_idx');
        });

        Schema::create('rewarded_ad_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('reward_session_id')->unique();
            $t->string('provider', 32)->default('admob');
            $t->string('provider_transaction_id', 160)->unique();
            $t->string('ad_unit_id', 120);
            $t->string('platform', 16);
            $t->unsignedInteger('reward_amount')->default(1);
            $t->unsignedBigInteger('credit_ledger_id')->nullable()->index();
            $t->string('status', 32)->default('rewarded'); // rewarded, rejected
            $t->timestamp('verified_at')->nullable();
            $t->timestamp('rewarded_at')->nullable();
            $t->timestamps();

            $t->index(['user_id', 'status', 'rewarded_at'], 'rewarded_tx_user_daily_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rewarded_ad_transactions');
        Schema::dropIfExists('rewarded_ad_sessions');
    }
};
