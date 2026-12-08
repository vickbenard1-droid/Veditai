<?php

namespace Tests\Feature;

use App\Models\CreditLedger;
use App\Models\MediaFile;
use App\Models\Project;
use App\Models\User;
use App\Models\VideoAnalysis;
use App\Services\Editorial\EditPlanValidator;
use App\Services\Worker\WorkerSignatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EditorialStage6Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['vedit.worker_secret' => 'cloudhostgh_stage6_test_hmac_secret_64']);
    }

    private function signedHeaders(string $body, string $workerId = 'cloudhostgh-vps-01'): array
    {
        $ts = time();
        $nonce = bin2hex(random_bytes(8));
        $sig = (new WorkerSignatureService())->sign($body, $ts, $nonce);

        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Vedit-Worker-Id' => $workerId,
            'X-Vedit-Timestamp' => (string) $ts,
            'X-Vedit-Nonce' => $nonce,
            'X-Vedit-Signature' => $sig,
        ];
    }

    private function seedUserProjectAndMedia(): array
    {
        $user = User::factory()->create();
        CreditLedger::create([
            'user_id' => $user->id,
            'delta' => 25,
            'reason' => 'purchase:pack_25',
            'reference' => 'paystack_stage6_' . $user->id,
        ]);

        $project = Project::create(['user_id' => $user->id, 'name' => 'Stage 6 E2E Film']);
        $m1 = MediaFile::create([
            'user_id' => $user->id,
            'name' => 'interview_take1.mp4',
            'file_path' => 'uploads/interview_take1.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 24.0,
        ]);
        $m2 = MediaFile::create([
            'user_id' => $user->id,
            'name' => 'studio_broll.mp4',
            'file_path' => 'uploads/studio_broll.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 8.0,
        ]);

        VideoAnalysis::create([
            'media_file_id' => $m1->id,
            'user_id' => $user->id,
            'duration' => 24.0,
            'silences_json' => [
                ['start' => 0.0, 'end' => 2.2],   // dead_air (0.92)
                ['start' => 10.0, 'end' => 11.0], // emotional_pause (protected)
            ],
            'speech_segments_json' => [
                ['start' => 2.2, 'end' => 22.0],
            ],
            'status' => 'completed',
        ]);

        return [$user, $project, [$m1->id, $m2->id]];
    }

    public function test_complete_end_to_end_editorial_pipeline_review_approval_and_worker_lifecycle(): void
    {
        [$user, $project, $mediaIds] = $this->seedUserProjectAndMedia();
        Sanctum::actingAs($user);

        // 1. Run unified editorial pipeline -> stops at pending_review, does NOT auto-enqueue, 0 credit deduction
        $runRes = $this->postJson('/api/studio/editorial/run', [
            'project_id' => $project->id,
            'media_ids' => $mediaIds,
            'profile' => 'documentary',
            'intensity' => 'balanced',
        ])->assertStatus(200)
          ->assertJsonPath('review_status', 'pending_review');

        $this->assertEquals(0, DB::table('worker_render_jobs')->count());
        $this->assertEquals(25, $user->creditBalance()); // Analysis & QC deduct 0 credits
        $fp1 = $runRes->json('timeline_fingerprint');

        // 2. Export blocked before owner approval
        $this->postJson('/api/studio/editorial/export', [
            'project_id' => $project->id,
            'idempotency_key' => 'exp-unapproved',
        ])->assertStatus(422);

        // 3. Scoped section edit + re-QC
        $this->postJson('/api/studio/editorial/section-edit', [
            'project_id' => $project->id,
            'section_id' => 'sec_1',
            'expected_fingerprint' => $fp1,
            'patch' => ['transition' => 'dissolve'],
        ])->assertStatus(200);

        $this->postJson('/api/studio/editorial/qc', ['project_id' => $project->id])
            ->assertStatus(200)
            ->assertJsonPath('checks_count', 11);

        // 4. Owner explicitly approves timeline
        $approveRes = $this->postJson('/api/studio/editorial/approve', ['project_id' => $project->id])
            ->assertStatus(200)
            ->assertJsonPath('approved', true);
        $approvedFp = $approveRes->json('approved_fingerprint');

        // 5. Idempotent export enqueue (201 then 200 duplicate)
        $exp1 = $this->postJson('/api/studio/editorial/export', [
            'project_id' => $project->id,
            'idempotency_key' => 'exp-approved-001',
        ])->assertStatus(201);
        $jobUuid = $exp1->json('job.job_uuid');

        $this->postJson('/api/studio/editorial/export', [
            'project_id' => $project->id,
            'idempotency_key' => 'exp-approved-001',
        ])->assertStatus(200)->assertJsonPath('duplicate', true);

        // 6. Worker HMAC poll -> progress -> validated complete
        $pollBody = json_encode(['max_concurrent_jobs' => 1]);
        $this->call('POST', '/api/worker/v2/poll', [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($pollBody)), $pollBody)
            ->assertStatus(200)
            ->assertJsonPath('job.job_uuid', $jobUuid);

        $progBody = json_encode(['status' => 'processing', 'progress_percent' => 70, 'current_stage' => 'Mixing audio & captions']);
        $this->call('POST', "/api/worker/v2/jobs/{$jobUuid}/progress", [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($progBody)), $progBody)
            ->assertStatus(200);

        $doneBody = json_encode([
            'file_path' => "exports/{$user->id}/master.mp4",
            'file_size' => 1240000,
            'duration' => 21.8,
            'video_codec' => 'h264',
            'av_drift_ms' => 15.0,
            'timeline_fingerprint' => $approvedFp,
        ]);
        $this->call('POST', "/api/worker/v2/jobs/{$jobUuid}/complete", [], [], [], $this->transformHeadersToServerVars($this->signedHeaders($doneBody)), $doneBody)
            ->assertStatus(200)
            ->assertJsonPath('job.status', 'completed');

        // Original media untouched
        $this->assertEquals(2, MediaFile::where('user_id', $user->id)->count());
    }

    public function test_all_27_profile_and_intensity_combinations_succeed_with_protected_pauses_intact(): void
    {
        [$user, $project, $mediaIds] = $this->seedUserProjectAndMedia();
        Sanctum::actingAs($user);

        $comboCount = 0;
        foreach (EditPlanValidator::VALID_PROFILES as $profile) {
            foreach (EditPlanValidator::VALID_INTENSITIES as $intensity) {
                $res = $this->postJson('/api/studio/editorial/run', [
                    'project_id' => $project->id,
                    'media_ids' => $mediaIds,
                    'profile' => $profile,
                    'intensity' => $intensity,
                ])->assertStatus(200);

                $removedCats = collect($res->json('timeline_state.removedSegments'))->pluck('category')->all();
                $this->assertNotContains('emotional_pause', $removedCats);
                $this->assertNotContains('natural_breathing', $removedCats);
                $comboCount++;
            }
        }
        $this->assertEquals(27, $comboCount);
    }

    public function test_cross_user_isolation_and_command_injection_rejection(): void
    {
        [$owner, $project, $mediaIds] = $this->seedUserProjectAndMedia();
        $attacker = User::factory()->create();

        // Attacker cannot run pipeline or export owner's project
        Sanctum::actingAs($attacker);
        $this->postJson('/api/studio/editorial/run', [
            'project_id' => $project->id,
            'media_ids' => $mediaIds,
        ])->assertStatus(403);

        $this->postJson('/api/studio/editorial/export', [
            'project_id' => $project->id,
            'idempotency_key' => 'hijack-1',
        ])->assertStatus(403);

        // Owner approves, then attempts invalid command-injection render_config -> 422
        Sanctum::actingAs($owner);
        $this->postJson('/api/studio/editorial/run', [
            'project_id' => $project->id,
            'media_ids' => $mediaIds,
        ])->assertStatus(200);
        $this->postJson('/api/studio/editorial/approve', ['project_id' => $project->id])->assertStatus(200);

        $this->postJson('/api/studio/editorial/export', [
            'project_id' => $project->id,
            'idempotency_key' => 'exp-inj-1',
            'render_config' => ['video_codec' => 'libx264; cat /etc/passwd'],
        ])->assertStatus(422);
    }
}
