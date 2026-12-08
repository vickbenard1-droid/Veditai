<?php

namespace Tests\Feature;

use App\Models\CreditLedger;
use App\Models\EditJob;
use App\Models\MediaFile;
use App\Models\Project;
use App\Models\User;
use App\Services\AiEditPlanService;
use App\Services\VideoProcessingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class MobilePhase1SafeguardsTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithCredits(int $credits = 20): User
    {
        $user = User::factory()->create();
        CreditLedger::create([
            'user_id' => $user->id,
            'delta' => $credits,
            'reason' => 'test_grant',
            'reference' => 'seed_' . $user->id,
        ]);
        return $user;
    }

    private function createMediaForUser(User $user): MediaFile
    {
        return MediaFile::create([
            'user_id' => $user->id,
            'name' => 'clip1.mp4',
            'file_path' => 'uploads/clip1.mp4',
            'mime_type' => 'video/mp4',
            'size_bytes' => 1024000,
            'duration' => 12.5,
        ]);
    }

    private function forceClientWasmMode(): void
    {
        $mock = Mockery::mock(VideoProcessingService::class);
        $mock->shouldReceive('isAvailable')->andReturn(false);
        $this->app->instance(VideoProcessingService::class, $mock);
    }

    public function test_existing_jobs_with_null_request_id_are_allowed(): void
    {
        $user = $this->createUserWithCredits(20);

        $job1 = EditJob::create(['user_id' => $user->id, 'request_id' => null]);
        $job2 = EditJob::create(['user_id' => $user->id, 'request_id' => null]);

        $this->assertNotEquals($job1->id, $job2->id);
        $this->assertNull($job1->request_id);
        $this->assertNull($job2->request_id);
    }

    public function test_new_unique_request_id_and_duplicate_returns_exact_existing_job_without_rerunning_pipeline(): void
    {
        $this->forceClientWasmMode();
        $user = $this->createUserWithCredits(20);
        $media = $this->createMediaForUser($user);
        $project = Project::create(['user_id' => $user->id, 'name' => 'My Vlog']);

        $planMock = Mockery::mock(AiEditPlanService::class);
        $planMock->shouldReceive('generatePlan')
            ->once()
            ->andReturn([
                'style' => 'vlog',
                'color_preset' => 'warm',
                'transition' => 'cut',
                'transition_duration' => 0.25,
                'segments' => [['media_id' => $media->id, 'start' => 0, 'end' => 10]],
            ]);
        $this->app->instance(AiEditPlanService::class, $planMock);

        Sanctum::actingAs($user);

        $payload = [
            'project_id' => $project->id,
            'media_ids' => [$media->id],
            'style' => 'vlog',
            'request_id' => 'req-unique-001',
        ];

        $first = $this->postJson('/api/studio/auto-edit/run', $payload);
        $first->assertStatus(200)
            ->assertJsonPath('request_id', 'req-unique-001')
            ->assertJsonPath('project_id', $project->id)
            ->assertJsonPath('credits_remaining', 17);

        $jobId = $first->json('job_id');

        // Second identical request must return the exact same job without re-running pipeline or deducting credits
        $second = $this->postJson('/api/studio/auto-edit/run', $payload);
        $second->assertStatus(200)
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('job_id', $jobId)
            ->assertJsonPath('project_id', $project->id)
            ->assertJsonPath('edit_plan.style', 'vlog')
            ->assertJsonPath('credits_remaining', 17);

        $this->assertEquals(1, EditJob::where('user_id', $user->id)->count());
    }

    public function test_legacy_idempotency_key_remains_functional(): void
    {
        $this->forceClientWasmMode();
        $user = $this->createUserWithCredits(20);
        $media = $this->createMediaForUser($user);
        Sanctum::actingAs($user);

        $payload = [
            'media_ids' => [$media->id],
            'style' => 'social_media',
            'idempotency_key' => 'legacy-key-99',
        ];

        $first = $this->postJson('/api/studio/auto-edit/run', $payload);
        $first->assertStatus(200)->assertJsonPath('credits_remaining', 17);

        $second = $this->postJson('/api/studio/auto-edit/run', $payload);
        $second->assertStatus(200)
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('job_id', $first->json('job_id'))
            ->assertJsonPath('credits_remaining', 17);
    }

    public function test_conflicting_request_id_and_idempotency_key_are_rejected(): void
    {
        $this->forceClientWasmMode();
        $user = $this->createUserWithCredits(20);
        $media = $this->createMediaForUser($user);
        Sanctum::actingAs($user);

        $res = $this->postJson('/api/studio/auto-edit/run', [
            'media_ids' => [$media->id],
            'request_id' => 'req-A',
            'idempotency_key' => 'req-B',
        ]);

        $res->assertStatus(422);
        $this->assertEquals(20, $user->creditBalance());
        $this->assertEquals(0, EditJob::where('user_id', $user->id)->count());
    }

    public function test_three_credit_refund_and_four_credit_subtitle_refund_and_null_fallback(): void
    {
        $user = $this->createUserWithCredits(10);

        // 3-credit refund
        $job3 = EditJob::create(['user_id' => $user->id, 'credits_charged' => 3]);
        $this->assertTrue($job3->close('failed', 'Render error'));
        $this->assertEquals(13, $user->creditBalance());

        // 4-credit refund (3 base + 1 subtitle)
        $job4 = EditJob::create(['user_id' => $user->id, 'credits_charged' => 4]);
        $this->assertTrue($job4->close('failed', 'Subtitle error'));
        $this->assertEquals(17, $user->creditBalance());

        // Existing NULL credits_charged fallback (refunds config default = 3)
        $jobNull = EditJob::create(['user_id' => $user->id, 'credits_charged' => null]);
        $this->assertTrue($jobNull->close('failed', 'Legacy error'));
        $this->assertEquals(20, $user->creditBalance());
    }

    public function test_double_refund_prevention_and_daily_refund_limit(): void
    {
        config(['vedit.max_refunds_per_day' => 2]);
        $user = $this->createUserWithCredits(10);

        $job1 = EditJob::create(['user_id' => $user->id, 'credits_charged' => 3]);
        $this->assertTrue($job1->close('failed', 'Fail 1'));
        // Calling close() again on same job must NOT refund twice
        $this->assertFalse($job1->close('failed', 'Fail 1 again'));
        $this->assertEquals(13, $user->creditBalance());

        $job2 = EditJob::create(['user_id' => $user->id, 'credits_charged' => 3]);
        $this->assertTrue($job2->close('failed', 'Fail 2'));
        $this->assertEquals(16, $user->creditBalance());

        // 3rd refund in 24h exceeds daily limit of 2
        $job3 = EditJob::create(['user_id' => $user->id, 'credits_charged' => 3]);
        $this->assertFalse($job3->close('failed', 'Fail 3'));
        $this->assertEquals(16, $user->creditBalance());
    }

    public function test_atomic_credit_deduction_insufficient_credits_creates_no_job(): void
    {
        $this->forceClientWasmMode();
        $user = $this->createUserWithCredits(2); // Needs 3
        $media = $this->createMediaForUser($user);
        Sanctum::actingAs($user);

        $res = $this->postJson('/api/studio/auto-edit/run', [
            'media_ids' => [$media->id],
            'request_id' => 'req-poor-001',
        ]);

        $res->assertStatus(402);
        $this->assertEquals(2, $user->creditBalance());
        $this->assertEquals(0, EditJob::where('user_id', $user->id)->count());
    }

    public function test_project_ownership_validation_blocks_other_users_project(): void
    {
        $this->forceClientWasmMode();
        $owner = $this->createUserWithCredits(20);
        $attacker = $this->createUserWithCredits(20);
        $media = $this->createMediaForUser($attacker);
        $ownersProject = Project::create(['user_id' => $owner->id, 'name' => 'Private Project']);

        Sanctum::actingAs($attacker);

        $res = $this->postJson('/api/studio/auto-edit/run', [
            'project_id' => $ownersProject->id,
            'media_ids' => [$media->id],
            'request_id' => 'req-hijack-001',
        ]);

        $res->assertStatus(403);
        $this->assertEquals(20, $attacker->creditBalance());
        $this->assertEquals(0, EditJob::where('user_id', $attacker->id)->count());
    }

    public function test_all_existing_and_new_mobile_style_mappings(): void
    {
        $existing = [
            'corporate', 'cinematic', 'documentary', 'social_media',
            'educational', 'promotional', 'vlog', 'interview', 'event_highlights',
        ];
        $styles = AiEditPlanService::editingStyles();

        foreach ($existing as $key) {
            $this->assertArrayHasKey($key, $styles, "Existing style '{$key}' must be preserved.");
            $this->assertEquals($key, AiEditPlanService::resolveStyleKey($key));
        }

        // New mobile direct styles
        foreach (['customize', 'montage', 'talking_head'] as $key) {
            $this->assertArrayHasKey($key, $styles, "Mobile style '{$key}' must exist.");
            $this->assertEquals($key, AiEditPlanService::resolveStyleKey($key));
        }

        // Backward-compatible aliases
        $this->assertEquals('social_media', AiEditPlanService::resolveStyleKey('reel'));
        $this->assertEquals('educational', AiEditPlanService::resolveStyleKey('tutorial'));

        // Verify generatePlan produces structured instructions for mobile styles
        $service = new AiEditPlanService();
        $plan = $service->generatePlan([
            ['media_id' => 1, 'duration' => 15.0, 'speech_segments' => []],
        ], ['style' => 'reel', 'target_duration' => 10]);

        $this->assertEquals('social_media', $plan['style']);
        $this->assertNotEmpty($plan['segments']);
    }

    public function test_existing_ai_editing_workflow_without_request_id_remains_functional(): void
    {
        $this->forceClientWasmMode();
        $user = $this->createUserWithCredits(20);
        $media = $this->createMediaForUser($user);
        Sanctum::actingAs($user);

        $res = $this->postJson('/api/studio/auto-edit/run', [
            'media_ids' => [$media->id],
            'style' => 'cinematic',
            'generate_subtitles' => true,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('engine', 'client_wasm')
            ->assertJsonPath('credits_remaining', 16); // 3 base + 1 subtitle = 4

        $job = EditJob::find($res->json('job_id'));
        $this->assertNotNull($job);
        $this->assertEquals(4, $job->credits_charged);
        $this->assertEquals('done', $job->status);
    }
}
