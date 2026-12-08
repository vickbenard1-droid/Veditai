<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Services\Editorial\EditorialInstructionResolver;
use App\Services\Editorial\EditorialLearningService;
use App\Services\Editorial\EditorialPreferenceService;
use App\Services\Editorial\EditorialSectionEditService;
use App\Services\Editorial\QualityControlService;
use App\Services\Worker\RenderJobValidator;
use App\Services\Worker\WorkerJobService;
use App\Services\Worker\WorkerSignatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class EditorialStage5Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['vedit.worker_secret' => 'test_stage5_hmac_secret_64_chars_long']);
    }

    private function signedHeaders(string $body, string $workerId = 'ubuntu-worker-1', ?int $ts = null, ?string $nonce = null, ?string $badSig = null): array
    {
        $ts = $ts ?? time();
        $nonce = $nonce ?? bin2hex(random_bytes(8));
        $sig = $badSig ?? (new WorkerSignatureService())->sign($body, $ts, $nonce);

        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Vedit-Worker-Id' => $workerId,
            'X-Vedit-Timestamp' => (string) $ts,
            'X-Vedit-Nonce' => $nonce,
            'X-Vedit-Signature' => $sig,
        ];
    }

    private function createApprovedProject(User $user): Project
    {
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Master Export Project',
            'timeline_state' => [
                'aspect_ratio' => '16:9',
                'color_preset' => 'documentary',
                'sections' => [['section_id' => 'sec_1', 'role' => 'cold_open']],
                'clips' => [['id' => 'c_1', 'section_id' => 'sec_1', 'media_id' => 1, 'source_in' => 0, 'source_out' => 10, 'duration' => 10, 'timeline_in' => 0, 'timeline_out' => 10]],
                'graphics' => [],
                'subtitles' => [],
                'audio' => ['dialogue' => ['gain_db' => 0], 'music' => ['volume_db' => -16], 'ducking' => ['enabled' => true]],
            ],
        ]);

        (new EditorialSectionEditService(new QualityControlService()))->approveTimeline($project, $user->id);
        $project->refresh();
        return $project;
    }

    public function test_four_tier_precedence_and_explicit_learning_safeguards(): void
    {
        $user = User::factory()->create();
        $prefSvc = new EditorialPreferenceService();
        $learnSvc = new EditorialLearningService($prefSvc);
        $resolver = new EditorialInstructionResolver($prefSvc);

        // Tier 1 default
        $r1 = $resolver->resolve($user->id);
        $this->assertEquals('clean_professional', $r1['resolved']['caption_style']);
        $this->assertEquals('general_editorial_rule', $r1['provenance']['caption_style']);

        // Manual overrides across 2 projects do NOT auto-promote or suggest yet
        $learnSvc->recordOverride($user->id, 101, 'caption_style', 'karaoke_highlight');
        $learnSvc->recordOverride($user->id, 102, 'caption_style', 'karaoke_highlight');
        $this->assertNull($prefSvc->getForUser($user->id));
        $this->assertEmpty($learnSvc->detectSuggestions($user->id));

        // 3rd distinct project triggers suggestion (still NOT silently saved)
        $learnSvc->recordOverride($user->id, 103, 'caption_style', 'karaoke_highlight');
        $suggestions = $learnSvc->detectSuggestions($user->id);
        $this->assertCount(1, $suggestions);
        $this->assertTrue($suggestions[0]['requires_explicit_approval']);
        $this->assertNull($prefSvc->getForUser($user->id));

        // Explicit user approval promotes to Tier 2
        $learnSvc->acceptSuggestion($user->id, 'caption_style', 'karaoke_highlight');
        $r2 = $resolver->resolve($user->id);
        $this->assertEquals('karaoke_highlight', $r2['resolved']['caption_style']);
        $this->assertEquals('saved_user_preference', $r2['provenance']['caption_style']);

        // Tier 3 (Project) overrides Tier 2; Tier 4 (Session) overrides Tier 3
        $r3 = $resolver->resolve($user->id, ['caption_style' => 'documentary'], []);
        $this->assertEquals('documentary', $r3['resolved']['caption_style']);
        $this->assertEquals('project_instruction', $r3['provenance']['caption_style']);

        $r4 = $resolver->resolve($user->id, ['caption_style' => 'documentary'], ['caption_style' => 'social_media_bold']);
        $this->assertEquals('social_media_bold', $r4['resolved']['caption_style']);
        $this->assertEquals('session_instruction', $r4['provenance']['caption_style']);

        // Reset clears Tier 2
        $this->assertTrue($prefSvc->resetForUser($user->id));
        $this->assertNull($prefSvc->getForUser($user->id));
    }

    public function test_worker_hmac_security_replay_protection_and_command_injection_blocking(): void
    {
        $payload = json_encode(['cpu_percent' => 12.5, 'ram_percent' => 40.0, 'disk_free_gb' => 80.0, 'active_jobs' => 0, 'max_concurrent_jobs' => 1]);

        // Valid HMAC succeeds
        $headers = $this->signedHeaders($payload, 'ubuntu-worker-1', time(), 'nonce_unique_1');
        $this->call('POST', '/api/worker/v2/heartbeat', [], [], [], $this->transformHeadersToServerVars($headers), $payload)
            ->assertStatus(200);

        // Replayed nonce -> 409 Conflict
        $this->call('POST', '/api/worker/v2/heartbeat', [], [], [], $this->transformHeadersToServerVars($headers), $payload)
            ->assertStatus(409);

        // Invalid signature -> 403 Forbidden
        $badSigHeaders = $this->signedHeaders($payload, 'ubuntu-worker-1', time(), 'nonce_bad_sig', 'deadbeef');
        $this->call('POST', '/api/worker/v2/heartbeat', [], [], [], $this->transformHeadersToServerVars($badSigHeaders), $payload)
            ->assertStatus(403);

        // Expired timestamp (> 300s) -> 401 Unauthorized
        $expiredHeaders = $this->signedHeaders($payload, 'ubuntu-worker-1', time() - 600, 'nonce_old');
        $this->call('POST', '/api/worker/v2/heartbeat', [], [], [], $this->transformHeadersToServerVars($expiredHeaders), $payload)
            ->assertStatus(401);

        // Command injection attempt in render config rejected
        $validator = new RenderJobValidator();
        $inj = $validator->validateRenderConfig(['video_codec' => 'libx264; rm -rf /', 'audio_codec' => 'aac', 'format' => 'mp4', 'resolution' => '1920x1080', 'fps' => 30]);
        $this->assertFalse($inj['valid']);
    }

    public function test_worker_job_lifecycle_concurrency_retry_cancellation_and_output_validation(): void
    {
        $user = User::factory()->create();
        $project = $this->createApprovedProject($user);
        $jobSvc = new WorkerJobService(new EditorialSectionEditService(new QualityControlService()), new RenderJobValidator());

        $cfg = ['video_codec' => 'libx264', 'audio_codec' => 'aac', 'format' => 'mp4', 'resolution' => '1920x1080', 'fps' => 30];

        // Idempotent enqueue
        $enq1 = $jobSvc->enqueue($project, $user->id, 'export-idemp-1', $cfg);
        $enq2 = $jobSvc->enqueue($project, $user->id, 'export-idemp-1', $cfg);
        $this->assertFalse($enq1['duplicate']);
        $this->assertTrue($enq2['duplicate']);
        $jobUuid = $enq1['job']['job_uuid'];
        $fingerprint = $enq1['job']['timeline_fingerprint'];

        // Second job enqueued to test concurrency limit = 1
        $enq3 = $jobSvc->enqueue($project, $user->id, 'export-idemp-2', $cfg);
        $jobUuid2 = $enq3['job']['job_uuid'];

        // Worker polls and claims job 1; second poll blocked by max_concurrent_jobs = 1
        $pollBody = json_encode(['max_concurrent_jobs' => 1]);
        $p1 = $this->call('POST', '/api/worker/v2/poll', [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($pollBody)), $pollBody)
            ->assertStatus(200);
        $this->assertEquals($jobUuid, $p1->json('job.job_uuid'));

        $p2 = $this->call('POST', '/api/worker/v2/poll', [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($pollBody)), $pollBody)
            ->assertStatus(200);
        $this->assertNull($p2->json('job'));

        // Progress update
        $progBody = json_encode(['status' => 'processing', 'progress_percent' => 55, 'current_stage' => 'Rendering H.264']);
        $this->call('POST', "/api/worker/v2/jobs/{$jobUuid}/progress", [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($progBody)), $progBody)
            ->assertStatus(200)
            ->assertJsonPath('job.progress_percent', 55);

        // Tampered timeline_fingerprint on complete -> 422 rejected
        $badOut = json_encode(['file_path' => 'exports/1/out.mp4', 'file_size' => 500000, 'duration' => 10.0, 'video_codec' => 'h264', 'timeline_fingerprint' => 'TAMPERED']);
        $this->call('POST', "/api/worker/v2/jobs/{$jobUuid}/complete", [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($badOut)), $badOut)
            ->assertStatus(422);

        // Valid FFprobe output -> 200 completed; duplicate completion is idempotent
        $goodOut = json_encode(['file_path' => 'exports/1/out.mp4', 'file_size' => 500000, 'duration' => 10.0, 'video_codec' => 'h264', 'av_drift_ms' => 12.0, 'timeline_fingerprint' => $fingerprint]);
        $this->call('POST', "/api/worker/v2/jobs/{$jobUuid}/complete", [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($goodOut)), $goodOut)
            ->assertStatus(200)
            ->assertJsonPath('job.status', 'completed');

        $this->call('POST', "/api/worker/v2/jobs/{$jobUuid}/complete", [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($goodOut)), $goodOut)
            ->assertStatus(200)
            ->assertJsonPath('duplicate', true);

        // User cancels job 2 cleanly
        $cancelled = $jobSvc->cancelJob($jobUuid2, $user->id);
        $this->assertEquals('cancelled', $cancelled['status']);
    }
}
