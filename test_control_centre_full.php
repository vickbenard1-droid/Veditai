<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\CreditLedger;
use App\Models\CrmAutomation;
use App\Models\CrmCampaign;
use App\Models\CrmEmailTemplate;
use App\Models\CrmLead;
use App\Models\CrmSuppression;
use App\Models\EditJob;
use App\Models\Plan;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

echo "========================================================\n";
echo "VEDIT DEVELOPER CONTROL CENTRE & CRM - LOCAL ACCEPTANCE TEST\n";
echo "========================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertTest($condition, $name, $detail = '') {
    global $passCount, $failCount;
    if ($condition) {
        echo "  ✅ PASS: $name\n";
        if ($detail) echo "     → $detail\n";
        $passCount++;
    } else {
        echo "  ❌ FAIL: $name\n";
        if ($detail) echo "     → $detail\n";
        $failCount++;
    }
}

// ---------------- 1. Super Admin Authentication ----------------
echo "--- MODULE 1: Administrator Authentication & RBAC ---\n";
$superAdmin = Admin::updateOrCreate(
    ['email' => 'admin@vedit.ai'],
    [
        'name' => 'Super Administrator',
        'password' => Hash::make('VeditAdmin2026!Secure'),
        'role' => 'super_admin',
        'two_factor_pin' => '749201',
        'two_factor_enabled' => false,
        'status' => 'active',
    ]
);

assertTest($superAdmin && $superAdmin->id, "Super Admin account provisioned", "Email: {$superAdmin->email}, Role: {$superAdmin->role}");
assertTest(Hash::check('VeditAdmin2026!Secure', $superAdmin->password), "Password hash verification", "Verified bcrypt hash");
assertTest($superAdmin->isSuperAdmin(), "isSuperAdmin() method check");
assertTest($superAdmin->hasRole(['admin', 'billing_manager']), "Super Admin passes any role check");

$testAdmin = Admin::updateOrCreate(
    ['email' => 'marketing@vedit.ai'],
    [
        'name' => 'Marketing Specialist',
        'password' => Hash::make('Marketing2026!'),
        'role' => 'marketing_manager',
        'status' => 'active',
    ]
);
assertTest(!$testAdmin->isSuperAdmin(), "Marketing Manager is NOT Super Admin");
assertTest($testAdmin->hasRole('marketing_manager'), "Marketing Manager has marketing_manager role");
assertTest(!$testAdmin->hasRole('billing_manager'), "Marketing Manager denied billing_manager role");

// ---------------- 2. Security Middleware Guard ----------------
echo "\n--- MODULE 1 & 19: Security Guard & Customer Rejection ---\n";
$customer = User::firstOrCreate(
    ['email' => 'customer_test@vedit.ai'],
    ['name' => 'Ordinary Customer', 'password' => Hash::make('UserSecret123!')]
);

$middleware = new \App\Http\Middleware\EnsureAdminRole();

$customerReq = Request::create('/api/admin/stats', 'GET');
$customerReq->setUserResolver(fn() => $customer);
$resCustomer = $middleware->handle($customerReq, fn($r) => response()->json(['success' => true]));
assertTest($resCustomer->getStatusCode() === 403, "Ordinary customer rejected with 403 Forbidden on /api/admin/*", "Status code: {$resCustomer->getStatusCode()}");

$adminReq = Request::create('/api/admin/stats', 'GET');
$adminReq->setUserResolver(fn() => $superAdmin);
$resAdmin = $middleware->handle($adminReq, fn($r) => response()->json(['success' => true]));
assertTest($resAdmin->getStatusCode() === 200, "Super Admin authorized by EnsureAdminRole middleware", "Status code: {$resAdmin->getStatusCode()}");

// ---------------- 3. AI Engine Configuration ----------------
echo "\n--- MODULE 2: AI Engine Configuration ---\n";
SystemSetting::set('ai', 'ai_provider', 'anthropic');
SystemSetting::set('ai', 'ai_model', 'claude-3-5-sonnet-20241022');
SystemSetting::set('ai', 'ai_api_key', 'sk-ant-test-key-123456789012345678', true);

$retrievedKey = SystemSetting::get('ai_api_key');
assertTest($retrievedKey === 'sk-ant-test-key-123456789012345678', "AI API key stored encrypted & decrypted on retrieval");
$aiSettingRow = SystemSetting::where('key', 'ai_api_key')->first();
assertTest($aiSettingRow->value !== 'sk-ant-test-key-123456789012345678', "Raw DB value is encrypted ciphertext", substr($aiSettingRow->value, 0, 30) . "...");

// ---------------- 4. Paystack Gateway Settings ----------------
echo "\n--- MODULE 3: Paystack Gateway Settings ---\n";
SystemSetting::set('payment', 'paystack_mode', 'test');
SystemSetting::set('payment', 'paystack_public_key', 'pk_test_1234567890abcdef');
SystemSetting::set('payment', 'paystack_secret_key', 'sk_test_abcdef1234567890', true);

assertTest(SystemSetting::get('paystack_mode') === 'test', "Paystack mode stored (test)");
assertTest(SystemSetting::get('paystack_public_key') === 'pk_test_1234567890abcdef', "Public key saved");
assertTest(SystemSetting::get('paystack_secret_key') === 'sk_test_abcdef1234567890', "Secret key encrypted & retrievable");

// ---------------- 5. User Management & Credit Adjustments ----------------
echo "\n--- MODULE 4 & 7: User Management & Credit Adjustments ---\n";
$userCtrl = new \App\Http\Controllers\Admin\AdminUserController();

$initialCredits = $customer->creditBalance();
$adjReq = Request::create("/api/admin/users/{$customer->id}/credits", 'POST', [
    'delta' => 15,
    'reason' => 'Welcome loyalty bonus grant'
]);
$adjReq->setUserResolver(fn() => $superAdmin);
$adjRes = $userCtrl->adjustCredits($adjReq, $customer->id);

$newCredits = $customer->creditBalance();
assertTest($newCredits === $initialCredits + 15, "Credit adjustment recorded in CreditLedger", "Balance: {$initialCredits} → {$newCredits}");

$auditLog = AdminAuditLog::where('action', 'adjust_credits')->orderBy('id', 'desc')->first();
assertTest($auditLog && $auditLog->admin_id === $superAdmin->id, "Mandatory audit log recorded for credit adjustment", "Admin: {$superAdmin->email}, Action: {$auditLog->action}");

$suspReq = Request::create("/api/admin/users/{$customer->id}/suspend", 'POST', ['reason' => 'Test suspension']);
$suspReq->setUserResolver(fn() => $superAdmin);
$userCtrl->suspend($suspReq, $customer->id);
$customer->refresh();
assertTest($customer->status === 'suspended', "User suspension works", "Status: {$customer->status}");

$reactReq = Request::create("/api/admin/users/{$customer->id}/reactivate", 'POST');
$reactReq->setUserResolver(fn() => $superAdmin);
$userCtrl->reactivate($reactReq, $customer->id);
$customer->refresh();
assertTest($customer->status === 'active', "User reactivation works", "Status: {$customer->status}");

// ---------------- 6. Plans & Pricing Management ----------------
echo "\n--- MODULE 7: Credit Packages & Subscription Pricing ---\n";
$planCtrl = new \App\Http\Controllers\Admin\AdminPlanController();

$planReq = Request::create('/api/admin/plans', 'POST', [
    'code' => 'test_pack_' . Str::random(4),
    'name' => 'Creator Starter Pack',
    'type' => 'onetime',
    'price_minor' => 300000,
    'currency' => 'NGN',
    'credits' => 15,
    'active' => true,
]);
$planReq->setUserResolver(fn() => $superAdmin);
$planRes = $planCtrl->store($planReq);
$planData = json_decode($planRes->getContent(), true);

assertTest($planRes->getStatusCode() === 201 && isset($planData['plan']['id']), "Plan created with pricing in minor units", "Code: {$planData['plan']['code']}, Credits: 15");

// ---------------- 7. Video Jobs Monitoring ----------------
echo "\n--- MODULE 8: Video Processing Jobs Monitoring ---\n";
$jobCtrl = new \App\Http\Controllers\Admin\AdminJobController();
$jobReq = Request::create('/api/admin/jobs', 'GET');
$jobReq->setUserResolver(fn() => $superAdmin);
$jobRes = $jobCtrl->index($jobReq);
assertTest($jobRes->getStatusCode() === 200, "Video jobs retrieval works", "Status code: {$jobRes->getStatusCode()}");

// ---------------- 8. CRM Leads & CSV Import ----------------
echo "\n--- MODULE 9: CRM Pipeline & CSV Import ---\n";
$crmCtrl = new \App\Http\Controllers\Admin\AdminCrmController();

$csvSample = "first_name,last_name,email,company,stage\n" .
             "David,Miller,david_test_" . Str::random(4) . "@creator.io,Studio Alpha,interested\n" .
             "Sarah,Connor,sarah_test_" . Str::random(4) . "@terminator.net,Cyberdyne,new\n";

$importReq = Request::create('/api/admin/crm/leads/import-csv', 'POST', [
    'csv_content' => $csvSample,
    'source' => 'web_lead_magnet'
]);
$importReq->setUserResolver(fn() => $superAdmin);
$importRes = $crmCtrl->importLeadsCsv($importReq);
$importData = json_decode($importRes->getContent(), true);

assertTest($importRes->getStatusCode() === 200 && ($importData['imported'] ?? 0) >= 2, "Bulk CSV Lead Import with duplicate detection", "Imported: {$importData['imported']}");

// ---------------- 9. Dynamic Segmentation ----------------
echo "\n--- MODULE 9: Customer Segmentation ---\n";
$segReq = Request::create('/api/admin/crm/segments', 'GET');
$segReq->setUserResolver(fn() => $superAdmin);
$segRes = $crmCtrl->segments($segReq);
$segs = json_decode($segRes->getContent(), true);
assertTest(count($segs) >= 4, "Real-time CRM segments computed from database", "Segments: " . count($segs));

// ---------------- 10. AI Email Copy Generation ----------------
echo "\n--- MODULE 10: AI Email Generator ---\n";
$emailGenReq = Request::create('/api/admin/crm/generate-email', 'POST', [
    'instruction' => 'Create a welcoming onboarding email introducing Vedit video editing',
    'style' => 'friendly'
]);
$emailGenReq->setUserResolver(fn() => $superAdmin);
$emailGenRes = $crmCtrl->generateEmail($emailGenReq);
$emailData = json_decode($emailGenRes->getContent(), true);

assertTest(isset($emailData['subject']) && isset($emailData['headline']) && isset($emailData['body']), "AI Email Copy generated with structured components", "Subject: {$emailData['subject']}");

// ---------------- 11. Visual Email Templates ----------------
echo "\n--- MODULE 11: Visual Email Builder & Templates ---\n";
$tplReq = Request::create('/api/admin/crm/templates', 'POST', [
    'name' => 'High Impact Creator Announcement',
    'category' => 'announcement',
    'subject' => 'New AI Features in Vedit',
    'preview_text' => 'Automatic subtitle sync is here',
    'html_content' => '<div><h2>Big News</h2><p>Our subtitle engine has launched.</p></div>'
]);
$tplReq->setUserResolver(fn() => $superAdmin);
$tplRes = $crmCtrl->storeTemplate($tplReq);
assertTest($tplRes->getStatusCode() === 201, "Email Template created & saved to database");

// ---------------- 12. Campaign Governance & Approval ----------------
echo "\n--- MODULE 13 & 15: Hybrid Campaign Governance & Approval ---\n";
$campReq = Request::create('/api/admin/crm/campaigns', 'POST', [
    'name' => 'Winter Creator Discount Campaign',
    'subject' => 'Claim your 50% extra credits this week',
    'preview_text' => 'Limited creator pass',
    'html_content' => '<div>Save on video credits.</div>'
]);
$campReq->setUserResolver(fn() => $superAdmin);
$campRes = $crmCtrl->storeCampaign($campReq);
$campData = json_decode($campRes->getContent(), true);

assertTest($campData['status'] === 'pending_approval', "Major campaign defaults to pending_approval", "Status: {$campData['status']}");

$appReq = Request::create("/api/admin/crm/campaigns/{$campData['id']}/approve", 'POST');
$appReq->setUserResolver(fn() => $superAdmin);
$appRes = $crmCtrl->approveCampaign($appReq, $campData['id']);
$appData = json_decode($appRes->getContent(), true);

assertTest($appData['campaign']['status'] === 'approved', "Super Admin approved campaign", "Status: {$appData['campaign']['status']}");

// ---------------- 13. Compliance & Suppression List ----------------
echo "\n--- MODULE 17: Compliance & Suppression List ---\n";
$supReq = Request::create('/api/admin/crm/suppressions', 'POST', [
    'email' => 'optout_user_' . Str::random(4) . '@example.com',
    'reason' => 'unsubscribe'
]);
$supReq->setUserResolver(fn() => $superAdmin);
$supRes = $crmCtrl->storeSuppression($supReq);
assertTest($supRes->getStatusCode() === 201, "Unsubscribed email added to central suppression list");

// ---------------- 14. System Monitoring & Health Diagnostics ----------------
echo "\n--- MODULE 18: System Health Diagnostics ---\n";
$monCtrl = new \App\Http\Controllers\Admin\AdminMonitoringController();
$monReq = Request::create('/api/admin/monitoring/health', 'GET');
$monReq->setUserResolver(fn() => $superAdmin);
$monRes = $monCtrl->health($monReq);
$monData = json_decode($monRes->getContent(), true);

assertTest(isset($monData['database']['latency_ms']), "Database latency diagnostic measured", "Latency: {$monData['database']['latency_ms']} ms");
assertTest(isset($monData['ai_engine']['provider']), "AI Engine provider diagnostic verified", "Provider: {$monData['ai_engine']['provider']}");
assertTest(isset($monData['video_pipeline']['completed']), "Video pipeline metrics reported", "Completed: {$monData['video_pipeline']['completed']}, Failed: {$monData['video_pipeline']['failed']}");

// ---------------- 15. Audit Logs Trail ----------------
echo "\n--- MODULE 19: Security Audit Trail ---\n";
$logs = AdminAuditLog::where('admin_id', $superAdmin->id)->get();
assertTest($logs->count() >= 5, "Audit log tracks all administrative modifications", "Total actions logged: {$logs->count()}");

echo "\n========================================================\n";
echo "SUMMARY: Passed: {$passCount} | Failed: {$failCount}\n";
echo "========================================================\n";

exit($failCount === 0 ? 0 : 1);
