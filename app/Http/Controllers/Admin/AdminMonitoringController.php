<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EditJob;
use App\Models\SystemSetting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminMonitoringController extends Controller
{
    /**
     * Return comprehensive system health and diagnostic metrics.
     */
    public function health(Request $request)
    {
        $startTime = microtime(true);
        $dbStatus = 'healthy';
        $dbLatency = 0;

        try {
            DB::select('SELECT 1');
            $dbLatency = round((microtime(true) - $startTime) * 1000, 2);
        } catch (\Throwable $e) {
            $dbStatus = 'down';
        }

        // AI Provider configuration health
        $aiProvider = SystemSetting::get('ai_provider', 'anthropic');
        $aiKey = SystemSetting::get('ai_api_key');
        $aiModel = SystemSetting::get('ai_model', 'claude-sonnet-5-5');
        $aiConfigured = !empty($aiKey);

        // Paystack configuration health
        $paystackSecret = SystemSetting::get('paystack_secret_key');
        $paystackPublic = SystemSetting::get('paystack_public_key');
        $paystackMode = SystemSetting::get('paystack_mode', 'test');
        $paystackConfigured = !empty($paystackSecret) && !empty($paystackPublic);

        // Mail configuration health
        $smtpHost = SystemSetting::get('smtp_host');
        $smtpUser = SystemSetting::get('smtp_user');
        $emailConfigured = !empty($smtpHost) && !empty($smtpUser);

        // Video processing jobs metrics
        $jobsPending = EditJob::where('status', 'pending')->count();
        $jobsProcessing = EditJob::where('status', 'processing')->count();
        $jobsFailed = EditJob::where('status', 'failed')->count();
        $jobsCompleted = EditJob::where('status', 'completed')->count();

        // System environment info
        $phpVersion = PHP_VERSION;
        $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB';
        $memoryLimit = ini_get('memory_limit');
        $maxUpload = ini_get('upload_max_filesize');
        $postMaxSize = ini_get('post_max_size');
        $serverTime = now()->toIso8601String();

        return response()->json([
            'status' => ($dbStatus === 'healthy' && $aiConfigured) ? 'healthy' : 'degraded',
            'server_time' => $serverTime,
            'database' => [
                'status' => $dbStatus,
                'latency_ms' => $dbLatency,
                'driver' => config('database.default'),
            ],
            'ai_engine' => [
                'provider' => $aiProvider,
                'model' => $aiModel,
                'configured' => $aiConfigured,
                'status' => $aiConfigured ? 'operational' : 'needs_configuration',
            ],
            'paystack' => [
                'mode' => $paystackMode,
                'configured' => $paystackConfigured,
                'status' => $paystackConfigured ? 'operational' : 'needs_configuration',
            ],
            'email_service' => [
                'configured' => $emailConfigured,
                'status' => $emailConfigured ? 'operational' : 'needs_configuration',
                'host' => $smtpHost ?: 'Not configured',
            ],
            'video_pipeline' => [
                'pending' => $jobsPending,
                'processing' => $jobsProcessing,
                'failed' => $jobsFailed,
                'completed' => $jobsCompleted,
            ],
            'runtime' => [
                'php_version' => $phpVersion,
                'memory_usage' => $memoryUsage,
                'memory_limit' => $memoryLimit,
                'upload_max_filesize' => $maxUpload,
                'post_max_size' => $postMaxSize,
            ],
        ]);
    }

    /**
     * Super-Admin-only idempotent additive schema sync for shared hosts without CLI SSH.
     */
    public function ensureSchema(Request $request)
    {
        $applied = [];

        if (!Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('status', 30)->default('active');
            });
            $applied[] = 'users.status';
        }

        if (!Schema::hasTable('video_analyses')) {
            Schema::create('video_analyses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('media_file_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->float('duration')->default(0);
                $table->integer('width')->default(0);
                $table->integer('height')->default(0);
                $table->float('fps')->default(0);
                $table->string('video_codec', 50)->nullable();
                $table->string('audio_codec', 50)->nullable();
                $table->bigInteger('bitrate')->default(0);
                $table->json('scenes_json')->nullable();
                $table->json('silences_json')->nullable();
                $table->json('black_frames_json')->nullable();
                $table->json('speech_segments_json')->nullable();
                $table->string('status', 30)->default('completed');
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
            $applied[] = 'video_analyses';
        }

        if (!Schema::hasTable('project_exports')) {
            Schema::create('project_exports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('edit_job_id')->nullable()->index();
                $table->string('preset', 120)->default('youtube');
                $table->string('aspect_ratio', 20)->default('16:9');
                $table->integer('width')->default(1920);
                $table->integer('height')->default(1080);
                $table->string('file_path')->nullable();
                $table->bigInteger('file_size')->default(0);
                $table->float('duration')->default(0);
                $table->string('subtitle_srt_path')->nullable();
                $table->string('subtitle_vtt_path')->nullable();
                $table->json('edit_plan_json')->nullable();
                $table->json('publishing_meta_json')->nullable();
                $table->string('status', 30)->default('pending');
                $table->integer('progress_percent')->default(0);
                $table->string('current_stage', 100)->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
            $applied[] = 'project_exports';
        }

        if (!Schema::hasTable('transcripts')) {
            Schema::create('transcripts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('media_file_id')->index();
                $table->unsignedBigInteger('user_id')->index();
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
            $applied[] = 'transcripts';
        }

        return response()->json(['ok' => true, 'applied' => $applied]);
    }
}
