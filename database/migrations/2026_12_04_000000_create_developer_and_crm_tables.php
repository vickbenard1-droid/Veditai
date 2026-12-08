<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Administrators
        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->enum('role', ['super_admin', 'admin', 'billing_manager', 'marketing_manager', 'support'])->default('admin');
            $t->string('two_factor_pin')->nullable();
            $t->boolean('two_factor_enabled')->default(false);
            $t->enum('status', ['active', 'suspended'])->default('active');
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_login_ip')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        // 2. Audit Logs
        Schema::create('admin_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $t->string('action'); // e.g. update_ai_key, adjust_credits, approve_campaign
            $t->string('resource_type')->nullable(); // e.g. User, Plan, Campaign
            $t->unsignedBigInteger('resource_id')->nullable();
            $t->json('details')->nullable();
            $t->string('ip_address')->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamps();
            $t->index(['admin_id', 'action']);
        });

        // 3. Encrypted System Settings
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('category'); // ai, payment, email, general
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->boolean('is_secret')->default(false);
            $t->timestamps();
            $t->index('category');
        });

        // 4. CRM Leads & Pipeline
        Schema::create('crm_leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('first_name');
            $t->string('last_name')->nullable();
            $t->string('email')->unique();
            $t->string('phone')->nullable();
            $t->string('company')->nullable();
            $t->enum('stage', ['new', 'contacted', 'interested', 'qualified', 'trial', 'converted', 'not_interested', 'unqualified'])->default('new');
            $t->string('source')->default('direct');
            $t->text('notes')->nullable();
            $t->boolean('marketing_consent')->default(false);
            $t->timestamp('consent_date')->nullable();
            $t->timestamps();
            $t->index(['stage', 'source']);
        });

        // 5. CRM Tags
        Schema::create('crm_tags', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('color', 7)->default('#8B5CF6');
            $t->timestamps();
        });

        Schema::create('crm_lead_tags', function (Blueprint $t) {
            $t->foreignId('lead_id')->constrained('crm_leads')->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained('crm_tags')->cascadeOnDelete();
            $t->primary(['lead_id', 'tag_id']);
        });

        // 6. Dynamic CRM Segments
        Schema::create('crm_segments', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('description')->nullable();
            $t->string('system_type')->nullable(); // e.g. new_users, low_credits, active_subscribers, inactive
            $t->json('filter_rules')->nullable();
            $t->timestamps();
        });

        // 7. Email Templates
        Schema::create('crm_email_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category')->default('marketing');
            $t->string('subject');
            $t->string('preview_text')->nullable();
            $t->longText('html_content');
            $t->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
        });

        // 8. Campaigns
        Schema::create('crm_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('objective')->nullable();
            $t->string('subject');
            $t->string('preview_text')->nullable();
            $t->foreignId('template_id')->nullable()->constrained('crm_email_templates')->nullOnDelete();
            $t->foreignId('target_segment_id')->nullable()->constrained('crm_segments')->nullOnDelete();
            $t->longText('html_content');
            $t->enum('status', ['draft', 'pending_approval', 'approved', 'scheduled', 'sending', 'sent', 'rejected', 'paused'])->default('draft');
            $t->foreignId('created_by')->constrained('admins')->cascadeOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->unsignedInteger('recipient_count')->default(0);
            $t->timestamps();
            $t->index('status');
        });

        // 9. Campaign Recipients & Delivery Tracking
        Schema::create('crm_campaign_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained('crm_campaigns')->cascadeOnDelete();
            $t->string('email');
            $t->enum('status', ['queued', 'sent', 'delivered', 'opened', 'clicked', 'bounced', 'failed'])->default('queued');
            $t->timestamp('opened_at')->nullable();
            $t->timestamp('clicked_at')->nullable();
            $t->string('error_message')->nullable();
            $t->timestamps();
            $t->index(['campaign_id', 'status']);
        });

        // 10. Marketing Automations (Hybrid workflows)
        Schema::create('crm_automations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('trigger_type'); // user_registered, first_edit, low_credits, renewal_reminder, cancellation, inactive
            $t->boolean('is_active')->default(true);
            $t->boolean('is_routine')->default(true); // routine can send automatically; major requires approval
            $t->foreignId('template_id')->nullable()->constrained('crm_email_templates')->nullOnDelete();
            $t->json('config')->nullable(); // delays, thresholds
            $t->timestamps();
        });

        Schema::create('crm_automation_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('automation_id')->constrained('crm_automations')->cascadeOnDelete();
            $t->string('recipient_email');
            $t->string('trigger_event');
            $t->string('action_taken');
            $t->enum('status', ['success', 'failed'])->default('success');
            $t->json('details')->nullable();
            $t->timestamps();
            $t->index(['automation_id', 'status']);
        });

        // 11. Central Suppression List (Unsubscribes & Bounces)
        Schema::create('crm_suppressions', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->enum('reason', ['unsubscribe', 'bounce', 'complaint', 'manual'])->default('unsubscribe');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_suppressions');
        Schema::dropIfExists('crm_automation_logs');
        Schema::dropIfExists('crm_automations');
        Schema::dropIfExists('crm_campaign_recipients');
        Schema::dropIfExists('crm_campaigns');
        Schema::dropIfExists('crm_email_templates');
        Schema::dropIfExists('crm_segments');
        Schema::dropIfExists('crm_lead_tags');
        Schema::dropIfExists('crm_tags');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('admins');
    }
};
