<?php

namespace App\Services\Worker;

use App\Models\Project;
use App\Services\Editorial\EditorialSectionEditService;
use App\Services\Editorial\QualityControlService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkerJobService
{
    public const VALID_STATES = [
        'pending', 'queued', 'claimed', 'downloading', 'processing',
        'validating', 'uploading', 'completed', 'failed', 'cancelled', 'retrying',
    ];

    public function __construct(
        protected EditorialSectionEditService $approvalService,
        protected RenderJobValidator $validator
    ) {}

    /**
     * Enqueue an approved project for external Ubuntu FFmpeg worker rendering (idempotent).
     */
    public function enqueue(Project $project, int $userId, string $idempotencyKey, array $renderConfig, int $priority = 5): array
    {
        // Enforce mandatory server-side owner approval & fingerprint integrity
        $this->approvalService->assertApprovedForExport($project, $userId);

        $cfgCheck = $this->validator->validateRenderConfig($renderConfig);
        if (!$cfgCheck['valid']) {
            throw new \InvalidArgumentException('Invalid render config: ' . implode(' ', $cfgCheck['errors']));
        }

        $fingerprint = QualityControlService::timelineFingerprint($project->timeline_state);

        return DB::transaction(function () use ($project, $userId, $idempotencyKey, $renderConfig, $priority, $fingerprint) {
            $existing = DB::table('worker_render_jobs')
                ->where('user_id', $userId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return ['duplicate' => true, 'job' => (array) $existing];
            }

            $uuid = (string) Str::uuid();
            $now = now('UTC');
            $id = DB::table('worker_render_jobs')->insertGetId([
                'job_uuid' => $uuid,
                'user_id' => $userId,
                'project_id' => $project->id,
                'idempotency_key' => $idempotencyKey,
                'processing_type' => 'master_export',
                'timeline_fingerprint' => $fingerprint,
                'render_config_json' => json_encode($renderConfig),
                'priority' => max(1, min(10, $priority)),
                'status' => 'queued',
                'progress_percent' => 0,
                'current_stage' => 'Queued for Ubuntu FFmpeg worker',
                'attempts' => 0,
                'max_attempts' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return ['duplicate' => false, 'job' => (array) DB::table('worker_render_jobs')->find($id)];
        });
    }

    /**
     * Atomically claim the highest-priority queued job respecting worker max_concurrent_jobs.
     */
    public function claimNextJob(string $workerId, int $maxConcurrent = 1): ?array
    {
        return DB::transaction(function () use ($workerId, $maxConcurrent) {
            $activeCount = DB::table('worker_render_jobs')
                ->where('worker_id', $workerId)
                ->whereIn('status', ['claimed', 'downloading', 'processing', 'validating', 'uploading'])
                ->count();

            if ($activeCount >= max(1, $maxConcurrent)) {
                return null;
            }

            $job = DB::table('worker_render_jobs')
                ->whereIn('status', ['queued', 'retrying'])
                ->orderByDesc('priority')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            if (!$job) {
                return null;
            }

            DB::table('worker_render_jobs')
                ->where('id', $job->id)
                ->update([
                    'status' => 'claimed',
                    'worker_id' => $workerId,
                    'attempts' => $job->attempts + 1,
                    'started_at' => now('UTC'),
                    'current_stage' => 'Claimed by worker',
                    'updated_at' => now('UTC'),
                ]);

            return (array) DB::table('worker_render_jobs')->find($job->id);
        });
    }

    public function updateProgress(string $jobUuid, string $workerId, string $status, int $percent, string $stage): array
    {
        if (!in_array($status, ['downloading', 'processing', 'validating', 'uploading'], true)) {
            throw new \InvalidArgumentException("Invalid progress status '{$status}'.");
        }

        $job = DB::table('worker_render_jobs')->where('job_uuid', $jobUuid)->where('worker_id', $workerId)->first();
        if (!$job) {
            throw new \RuntimeException('Worker job not found or owned by another worker.');
        }

        DB::table('worker_render_jobs')->where('id', $job->id)->update([
            'status' => $status,
            'progress_percent' => max(0, min(99, $percent)),
            'current_stage' => mb_substr($stage, 0, 120),
            'updated_at' => now('UTC'),
        ]);

        return (array) DB::table('worker_render_jobs')->find($job->id);
    }

    public function completeJob(string $jobUuid, string $workerId, array $outputMeta): array
    {
        return DB::transaction(function () use ($jobUuid, $workerId, $outputMeta) {
            $job = DB::table('worker_render_jobs')
                ->where('job_uuid', $jobUuid)
                ->where('worker_id', $workerId)
                ->lockForUpdate()
                ->first();

            if (!$job) {
                throw new \RuntimeException('Worker job not found.');
            }
            if ($job->status === 'completed') {
                return ['duplicate' => true, 'job' => (array) $job];
            }

            $outCheck = $this->validator->validateRenderedOutput($outputMeta, $job->timeline_fingerprint);
            if (!$outCheck['valid']) {
                throw new \InvalidArgumentException('Output validation failed: ' . implode(' ', $outCheck['errors']));
            }

            DB::table('worker_render_jobs')->where('id', $job->id)->update([
                'status' => 'completed',
                'progress_percent' => 100,
                'current_stage' => 'Completed & validated',
                'output_meta_json' => json_encode($outputMeta),
                'completed_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

            return ['duplicate' => false, 'job' => (array) DB::table('worker_render_jobs')->find($job->id)];
        });
    }

    public function failJob(string $jobUuid, string $workerId, string $errorMessage): array
    {
        $job = DB::table('worker_render_jobs')->where('job_uuid', $jobUuid)->where('worker_id', $workerId)->first();
        if (!$job) {
            throw new \RuntimeException('Worker job not found.');
        }

        $shouldRetry = $job->attempts < $job->max_attempts;
        DB::table('worker_render_jobs')->where('id', $job->id)->update([
            'status' => $shouldRetry ? 'retrying' : 'failed',
            'worker_id' => $shouldRetry ? null : $workerId,
            'current_stage' => $shouldRetry ? 'Scheduled for retry' : 'Failed',
            'error_message' => mb_substr($errorMessage, 0, 500),
            'updated_at' => now('UTC'),
        ]);

        return (array) DB::table('worker_render_jobs')->find($job->id);
    }

    public function cancelJob(string $jobUuid, int $userId): array
    {
        $job = DB::table('worker_render_jobs')->where('job_uuid', $jobUuid)->where('user_id', $userId)->first();
        if (!$job) {
            throw new \RuntimeException('Render job not found.');
        }
        if (in_array($job->status, ['completed', 'cancelled'], true)) {
            throw new \InvalidArgumentException('Cannot cancel a completed or already cancelled job.');
        }

        DB::table('worker_render_jobs')->where('id', $job->id)->update([
            'status' => 'cancelled',
            'current_stage' => 'Cancelled by user',
            'updated_at' => now('UTC'),
        ]);

        return (array) DB::table('worker_render_jobs')->find($job->id);
    }
}
