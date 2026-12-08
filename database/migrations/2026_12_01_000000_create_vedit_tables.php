<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();             // e.g. pack_5, monthly, yearly
            $t->string('name');
            $t->enum('type', ['onetime', 'monthly', 'yearly']);
            $t->unsignedBigInteger('price_minor');    // kobo (NGN) or cents
            $t->string('currency', 3)->default('NGN');
            $t->unsignedInteger('credits');           // credits granted per successful charge
            $t->string('paystack_plan_code')->nullable(); // PLN_xxx for subscriptions
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained();
            $t->string('paystack_subscription_code')->nullable()->index();
            $t->string('paystack_customer_code')->nullable()->index();
            $t->string('status')->default('active');  // active, cancelled
            $t->timestamp('current_period_end')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'plan_id']);
        });

        Schema::create('credit_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->integer('delta');                     // +grant, -spend
            $t->string('reason');                     // trial, purchase:monthly, job
            $t->string('reference')->nullable();
            $t->timestamps();
            $t->index('user_id');
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->nullable()->constrained();
            $t->string('reference')->unique();        // makes webhooks idempotent
            $t->unsignedBigInteger('amount_minor')->default(0);
            $t->string('status')->default('success');
            $t->timestamps();
        });

        Schema::create('edit_jobs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('status')->default('open');    // open, done, failed
            $t->unsignedInteger('steps')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['edit_jobs', 'payments', 'credit_ledger', 'subscriptions', 'plans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
