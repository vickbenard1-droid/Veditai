<?php

use App\Http\Controllers\Admin\AdminAdminController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminCrmController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminFinanceController;
use App\Http\Controllers\Admin\AdminJobController;
use App\Http\Controllers\Admin\AdminMonitoringController;
use App\Http\Controllers\Admin\AdminPlanController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\AudioStudioController;
use App\Http\Controllers\AutoEditWorkflowController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ChunkedUploadController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\AdminRewardedAdsController;
use App\Http\Controllers\EditorialPipelineController;
use App\Http\Controllers\EditorialReviewController;
use App\Http\Controllers\RewardedAdController;
use App\Http\Controllers\SocialStudioController;
use App\Http\Controllers\SubtitleController;
use App\Http\Controllers\VideoStudioController;
use App\Http\Controllers\WorkerCallbackController;
use App\Http\Controllers\WorkerOrchestrationController;
use App\Models\CrmSuppression;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Lightweight PWA Connectivity Health Check (Never cached)
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'vedit',
        'timestamp' => now()->toIso8601String(),
    ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
});

// External Ubuntu Render Worker Signed Endpoints (HMAC-SHA256 + Signed URLs, zero DB exposure)
Route::get('/worker/media/{id}', [WorkerCallbackController::class, 'downloadSignedMedia'])->name('worker.media.download');
Route::post('/worker/exports/{id}/progress', [WorkerCallbackController::class, 'progress']);
Route::post('/worker/exports/{id}/complete', [WorkerCallbackController::class, 'complete']);
Route::post('/worker/exports/{id}/fail', [WorkerCallbackController::class, 'fail']);

// V2.1 External Ubuntu FFmpeg Worker V2 (HMAC-SHA256 + Timestamp + Nonce Replay Protection)
Route::prefix('worker/v2')->group(function () {
    Route::post('/heartbeat', [WorkerOrchestrationController::class, 'heartbeat']);
    Route::post('/poll', [WorkerOrchestrationController::class, 'poll']);
    Route::post('/jobs/{jobUuid}/progress', [WorkerOrchestrationController::class, 'progress']);
    Route::post('/jobs/{jobUuid}/complete', [WorkerOrchestrationController::class, 'complete']);
    Route::post('/jobs/{jobUuid}/fail', [WorkerOrchestrationController::class, 'fail']);
});

// Public Google AdMob Server-Side Verification (SSV) Callback (ECDSA-SHA256 verified)
Route::get('/ads/admob/ssv', [RewardedAdController::class, 'admobSsvCallback'])->middleware('throttle:120,1');

// Public Customer Auth & Plans
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/plans', [PlanController::class, 'index']);
Route::post('/paystack/webhook', [PaystackWebhookController::class, 'handle']);

// Public Unsubscribe Endpoint (for marketing email footers)
Route::post('/unsubscribe', function (Request $request) {
    $email = strtolower(trim($request->input('email', '')));
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        CrmSuppression::firstOrCreate(['email' => $email], ['reason' => 'unsubscribe']);
        return response()->json(['message' => 'You have been successfully unsubscribed.']);
    }
    return response()->json(['message' => 'Invalid email address.'], 422);
});

// Administrator Authentication (Rate limited, private login)
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');

// Authenticated Customer Endpoints
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/checkout', [CheckoutController::class, 'create']);
    Route::get('/checkout/verify', [CheckoutController::class, 'verify']);
    Route::post('/jobs/start', [JobController::class, 'start'])->middleware('throttle:30,1');
    Route::post('/jobs/{job}/finish', [JobController::class, 'finish']);
    Route::post('/agent/step', [AgentController::class, 'step'])->middleware('throttle:90,1');

    // Media Library APIs (Standard + Chunked Large-File Uploads up to 2GB)
    Route::get('/media', [MediaController::class, 'index']);
    Route::post('/media/upload', [MediaController::class, 'upload'])->middleware('throttle:30,1');
    Route::post('/media/chunk/init', [ChunkedUploadController::class, 'init']);
    Route::post('/media/chunk/upload', [ChunkedUploadController::class, 'uploadChunk']);
    Route::post('/media/chunk/complete', [ChunkedUploadController::class, 'complete']);
    Route::delete('/media/{id}', [MediaController::class, 'destroy']);
    Route::post('/media/{id}/delete', [MediaController::class, 'destroy']);

    // Project Management APIs
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{id}', [ProjectController::class, 'show']);
    Route::match(['put', 'post'], '/projects/{id}', [ProjectController::class, 'update']);
    Route::post('/projects/{id}/duplicate', [ProjectController::class, 'duplicate']);
    Route::delete('/projects/{id}', [ProjectController::class, 'destroy']);
    Route::post('/projects/{id}/delete', [ProjectController::class, 'destroy']);

    // AI Video Editing Studio APIs (Phase 2+)
    Route::get('/studio/presets', [VideoStudioController::class, 'presets']);
    Route::post('/studio/media/{id}/analyze', [VideoStudioController::class, 'analyzeMedia']);
    Route::post('/studio/edit-plan', [VideoStudioController::class, 'generateEditPlan']);
    Route::post('/studio/render', [VideoStudioController::class, 'render']);
    Route::get('/studio/exports', [VideoStudioController::class, 'exports']);
    Route::post('/studio/exports/create', [VideoStudioController::class, 'createExportJob']);
    Route::post('/studio/exports/dispatch', [VideoStudioController::class, 'dispatchRenderJob']);
    Route::get('/studio/exports/{id}/status', [VideoStudioController::class, 'exportStatus']);
    Route::post('/studio/exports/{id}/complete', [VideoStudioController::class, 'completeExportJob']);
    Route::post('/studio/exports/{id}/cancel', [VideoStudioController::class, 'cancelExportJob']);

    // AI Speech & Subtitle Studio APIs (Phase 3)
    Route::get('/studio/subtitles/presets', [SubtitleController::class, 'presets']);
    Route::post('/studio/media/{id}/transcribe', [SubtitleController::class, 'transcribe']);
    Route::get('/studio/transcripts/{id}', [SubtitleController::class, 'show']);
    Route::match(['put', 'post'], '/studio/transcripts/{id}', [SubtitleController::class, 'update']);
    Route::get('/studio/transcripts/{id}/export/{format}', [SubtitleController::class, 'export']);
    Route::post('/studio/transcripts/{id}/burn', [SubtitleController::class, 'burn']);

    // AI Audio Studio APIs (Phase 4)
    Route::get('/studio/audio/catalog', [AudioStudioController::class, 'catalog']);
    Route::post('/studio/media/{id}/audio/enhance', [AudioStudioController::class, 'enhancePreview']);
    Route::post('/studio/audio/mix', [AudioStudioController::class, 'mix']);

    // Social Media Formatting & Publishing Studio APIs (Phase 5)
    Route::get('/studio/social/presets', [SocialStudioController::class, 'presets']);
    Route::post('/studio/social/export', [SocialStudioController::class, 'export']);
    Route::post('/studio/social/publishing-pack', [SocialStudioController::class, 'publishingPack']);

    // Unified AI Auto-Edit Workflow & Credit Estimation (Phase 6)
    Route::post('/studio/auto-edit/estimate', [AutoEditWorkflowController::class, 'estimate']);
    Route::post('/studio/auto-edit/run', [AutoEditWorkflowController::class, 'run']);
    Route::get('/studio/auto-edit/status/{jobId}', [AutoEditWorkflowController::class, 'status']);

    // V2.1 Editorial Intelligence — Unified Pipeline, QC, Review & Export (Stages 4-6)
    Route::post('/studio/editorial/run', [EditorialPipelineController::class, 'run']);
    Route::post('/studio/editorial/export', [EditorialPipelineController::class, 'export']);
    Route::post('/studio/editorial/qc', [EditorialReviewController::class, 'runQc']);
    Route::post('/studio/editorial/approve', [EditorialReviewController::class, 'approve']);
    Route::post('/studio/editorial/section-edit', [EditorialReviewController::class, 'sectionEdit']);
    Route::post('/studio/editorial/undo', [EditorialReviewController::class, 'undo']);
    Route::post('/studio/editorial/redo', [EditorialReviewController::class, 'redo']);

    // Native Rewarded Advertising & Free Credit Rewards (AdMob SSV)
    Route::post('/ads/rewarded/session', [RewardedAdController::class, 'createSession'])->middleware('throttle:30,1');
    Route::get('/ads/rewarded/status/{uuid}', [RewardedAdController::class, 'status']);
    Route::get('/ads/rewarded/summary', [RewardedAdController::class, 'summary']);
    Route::get('/ads/rewarded/history', [RewardedAdController::class, 'history']);
});

// Direct CSV Export (Validates token via query or header for one-click browser downloads)
Route::get('/admin/finance/export', [AdminFinanceController::class, 'exportTransactionsCsv']);

// ==========================================
// DEVELOPER CONTROL CENTRE & CRM APIS
// Strictly guarded by ensure_admin middleware
// ==========================================
Route::middleware(['auth:sanctum', 'ensure_admin'])->prefix('admin')->group(function () {
    Route::get('/me', [AdminAuthController::class, 'me']);
    Route::post('/logout', [AdminAuthController::class, 'logout']);
    Route::get('/stats', [AdminDashboardController::class, 'stats']);

    // System Monitoring & Health Diagnostics
    Route::get('/monitoring/health', [AdminMonitoringController::class, 'health']);
    Route::post('/monitoring/ensure-schema', [AdminMonitoringController::class, 'ensureSchema']);

    // Settings (AI, Payment, Email)
    Route::get('/settings/ai', [AdminSettingController::class, 'getAiConfig']);
    Route::post('/settings/ai', [AdminSettingController::class, 'updateAiConfig']);
    Route::post('/settings/ai/test', [AdminSettingController::class, 'testAiConnection']);

    Route::get('/settings/payment', [AdminSettingController::class, 'getPaymentConfig']);
    Route::post('/settings/payment', [AdminSettingController::class, 'updatePaymentConfig']);
    Route::post('/settings/payment/test', [AdminSettingController::class, 'testPaymentConnection']);

    Route::get('/settings/email', [AdminSettingController::class, 'getEmailConfig']);
    Route::post('/settings/email', [AdminSettingController::class, 'updateEmailConfig']);

    // Monetisation -> Rewarded Ads (AdMob SSV Configuration & Analytics)
    Route::get('/rewarded-ads/config', [AdminRewardedAdsController::class, 'getConfig']);
    Route::post('/rewarded-ads/config', [AdminRewardedAdsController::class, 'updateConfig']);

    // Users & Customer Accounts
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::get('/users/{id}', [AdminUserController::class, 'show']);
    Route::post('/users/{id}/credits', [AdminUserController::class, 'adjustCredits']);
    Route::post('/users/{id}/suspend', [AdminUserController::class, 'suspend']);
    Route::post('/users/{id}/reactivate', [AdminUserController::class, 'reactivate']);
    Route::post('/users/{id}/reset-password', [AdminUserController::class, 'resetPassword']);

    // Pricing & Credit Packages Management
    Route::get('/plans', [AdminPlanController::class, 'index']);
    Route::post('/plans', [AdminPlanController::class, 'store']);
    Route::match(['put', 'post'], '/plans/{id}', [AdminPlanController::class, 'update']);
    Route::delete('/plans/{id}', [AdminPlanController::class, 'destroy']);
    Route::post('/plans/{id}/delete', [AdminPlanController::class, 'destroy']);

    // Video Jobs Monitoring
    Route::get('/jobs', [AdminJobController::class, 'index']);
    Route::post('/jobs/{id}/retry', [AdminJobController::class, 'retry']);

    // Finance & Transactions
    Route::get('/finance/transactions', [AdminFinanceController::class, 'transactions']);
    Route::get('/finance/subscriptions', [AdminFinanceController::class, 'subscriptions']);

    // CRM: Leads, Segmentation, Templates, AI Email & Campaigns
    Route::get('/crm/leads', [AdminCrmController::class, 'leads']);
    Route::post('/crm/leads', [AdminCrmController::class, 'storeLead']);
    Route::match(['put', 'post'], '/crm/leads/{id}', [AdminCrmController::class, 'updateLead']);
    Route::post('/crm/leads/import-csv', [AdminCrmController::class, 'importLeadsCsv']);
    Route::post('/crm/leads/sync-users', [AdminCrmController::class, 'syncUsers']);
    Route::get('/crm/segments', [AdminCrmController::class, 'segments']);
    Route::post('/crm/generate-email', [AdminCrmController::class, 'generateEmail']);

    Route::get('/crm/templates', [AdminCrmController::class, 'templates']);
    Route::post('/crm/templates', [AdminCrmController::class, 'storeTemplate']);
    Route::match(['put', 'post'], '/crm/templates/{id}', [AdminCrmController::class, 'updateTemplate']);
    Route::delete('/crm/templates/{id}', [AdminCrmController::class, 'deleteTemplate']);
    Route::post('/crm/templates/{id}/delete', [AdminCrmController::class, 'deleteTemplate']);

    Route::get('/crm/campaigns', [AdminCrmController::class, 'campaigns']);
    Route::post('/crm/campaigns', [AdminCrmController::class, 'storeCampaign']);
    Route::post('/crm/campaigns/{id}/approve', [AdminCrmController::class, 'approveCampaign']);
    Route::post('/crm/campaigns/{id}/send', [AdminCrmController::class, 'sendCampaign']);
    Route::post('/crm/test-email', [AdminCrmController::class, 'sendTestEmail']);

    Route::get('/crm/analytics', [AdminCrmController::class, 'analytics']);
    Route::get('/crm/suppressions', [AdminCrmController::class, 'suppressions']);
    Route::post('/crm/suppressions', [AdminCrmController::class, 'storeSuppression']);
    Route::delete('/crm/suppressions/{id}', [AdminCrmController::class, 'deleteSuppression']);
    Route::post('/crm/suppressions/{id}/delete', [AdminCrmController::class, 'deleteSuppression']);

    Route::get('/crm/automations', [AdminCrmController::class, 'automations']);
    Route::post('/crm/automations/{id}/toggle', [AdminCrmController::class, 'toggleAutomation']);

    // Audit Logs
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index']);

    // Administrator Team Accounts (Super Admin only)
    Route::get('/administrators', [AdminAdminController::class, 'index']);
    Route::post('/administrators', [AdminAdminController::class, 'store']);
    Route::match(['put', 'post'], '/administrators/{id}', [AdminAdminController::class, 'update']);
    Route::delete('/administrators/{id}', [AdminAdminController::class, 'destroy']);
    Route::post('/administrators/{id}/delete', [AdminAdminController::class, 'destroy']);
});
