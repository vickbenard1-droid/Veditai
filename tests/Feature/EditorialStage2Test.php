<?php

namespace Tests\Feature;

use App\Models\EditJob;
use App\Models\MediaFile;
use App\Models\Project;
use App\Models\User;
use App\Models\VideoAnalysis;
use App\Services\Editorial\EditorialDirectorService;
use App\Services\Editorial\EditPlanValidator;
use App\Services\Editorial\FootageIntelligenceService;
use App\Services\Editorial\IntelligentCutService;
use App\Services\Editorial\TimelineAssemblyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialStage2Test extends TestCase
{
    use RefreshDatabase;

    private function buildFixture(): array
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Stage 2 Documentary',
            'timeline_state' => [
                'clips' => [['id' => 'legacy_1', 'mediaId' => 999, 'start' => 0, 'end' => 5]],
                'aspect_ratio' => '16:9',
            ],
        ]);
        $job = EditJob::create(['user_id' => $user->id, 'project_id' => $project->id]);

        $clipA = MediaFile::create([
            'user_id' => $user->id,
            'name' => 'interview_take1.mp4',
            'file_path' => 'uploads/interview_take1.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 30.0,
        ]);
        $clipB = MediaFile::create([
            'user_id' => $user->id,
            'name' => 'interview_take2.mp4',
            'file_path' => 'uploads/interview_take2.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 20.0,
        ]);
        $broll = MediaFile::create([
            'user_id' => $user->id,
            'name' => 'office_broll.mp4',
            'file_path' => 'uploads/office_broll.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 8.0,
        ]);

        VideoAnalysis::create([
            'media_file_id' => $clipA->id,
            'user_id' => $user->id,
            'duration' => 30.0,
            'silences_json' => [
                ['start' => 0.0, 'end' => 2.5],   // dead_air (conf 0.92 -> auto-cut)
                ['start' => 12.0, 'end' => 13.0], // emotional_pause (protected -> NEVER cut)
                ['start' => 20.0, 'end' => 20.5], // natural_breathing (protected -> NEVER cut)
            ],
            'speech_segments_json' => [
                ['start' => 2.5, 'end' => 3.5],
                ['start' => 5.0, 'end' => 29.0],  // false_start (conf 0.88 -> auto-cut)
            ],
            'status' => 'completed',
        ]);

        $index = (new FootageIntelligenceService())->analyzeProjectFootage($project->id, [$clipA, $clipB, $broll]);
        $plan = (new EditorialDirectorService(new EditPlanValidator()))->generateEditPlan($index, [
            'profile' => 'documentary',
            'intensity' => 'balanced',
        ]);

        // Add a mid-confidence (0.72) review-required cut to verify preservation + review flagging
        $plan['proposed_cuts'][] = [
            'cut_id' => 'cut_review_mid',
            'media_id' => $clipB->id,
            'source_in' => 5.0,
            'source_out' => 6.5,
            'category' => 'dead_air',
            'reason' => 'Moderate confidence pause',
            'evidence' => 'Low RMS dip',
            'confidence' => 0.72,
            'auto_apply' => false,
            'review_recommended' => true,
            'reversible' => true,
        ];

        return [$user, $project, $job, [$clipA, $clipB, $broll], $plan];
    }

    public function test_cuts_assembly_tracks_snapshot_and_restoration(): void
    {
        [$user, $project, $job, $media, $plan] = $this->buildFixture();
        $cutSvc = new IntelligentCutService();
        $assembly = new TimelineAssemblyService(new EditPlanValidator(), $cutSvc);

        $state = $assembly->assembleAndPersist($project, $plan, $job->id);

        // 1 & 5. High-confidence cuts applied & recorded in removedSegments
        $this->assertNotEmpty($state['removedSegments']);
        $removedCats = collect($state['removedSegments'])->pluck('category')->all();
        $this->assertContains('dead_air', $removedCats);
        $this->assertContains('false_start', $removedCats);
        $this->assertEquals($project->id, $state['removedSegments'][0]['project_id']);
        $this->assertEquals($job->id, $state['removedSegments'][0]['edit_job_id']);

        // 2 & 3. Low-confidence cut flagged in reviewCuts; protected categories NEVER cut
        $this->assertCount(1, $state['reviewCuts']);
        $this->assertEquals('cut_review_mid', $state['reviewCuts'][0]['cut_id']);
        $this->assertNotContains('emotional_pause', $removedCats);
        $this->assertNotContains('natural_breathing', $removedCats);

        // 4. Original media immutable
        $this->assertEquals(3, MediaFile::count());

        // 7, 8, 9, 10, 11. Multi-clip order, B-roll, audio, captions, graphics, backward-compatible keys & snapshot
        $this->assertNotEmpty($state['clips']);
        $this->assertNotEmpty($state['broll']);
        $this->assertArrayHasKey('audio', $state);
        $this->assertArrayHasKey('subtitles', $state);
        $this->assertNotEmpty($state['graphics']);
        $this->assertEquals('documentary', $state['style']);
        $this->assertEquals('16:9', $state['aspect_ratio']);
        $this->assertEquals('pending_review', $state['reviewState']['status']);
        $this->assertNotNull($state['previousSnapshot']);
        $this->assertEquals('legacy_1', $state['previousSnapshot']['timeline_state']['clips'][0]['id']);

        // 14. Persisted atomically on project
        $project->refresh();
        $this->assertEquals('2.1', $project->timeline_state['schema_version']);

        // 6. Reversible cut restoration reconstructs timeline without damaging surrounding clips
        $beforeCount = count($state['clips']);
        $cutIdToRestore = $state['removedSegments'][0]['cut_id'];
        $restored = $cutSvc->restoreRemovedSegment($state, $cutIdToRestore);
        $this->assertCount($beforeCount + 1, $restored['clips']);
        $this->assertTrue($restored['removedSegments'][0]['restored']);
    }

    public function test_duplicate_clip_prevention(): void
    {
        [$user, $project, $job, $media, $plan] = $this->buildFixture();
        // Inject exact duplicate clip
        $plan['clips'][] = $plan['clips'][0];

        $assembly = new TimelineAssemblyService(new EditPlanValidator(), new IntelligentCutService());
        $state = $assembly->assembleAndPersist($project, $plan, $job->id);

        $keys = array_map(fn($c) => "{$c['media_id']}:{$c['source_in']}:{$c['source_out']}", $state['clips']);
        $this->assertEquals(count($keys), count(array_unique($keys)));
    }

    public function test_invalid_media_ownership_is_rejected_and_preserves_previous_timeline(): void
    {
        [$user, $project, $job, $media, $plan] = $this->buildFixture();
        $otherUser = User::factory()->create();
        $stolenMedia = MediaFile::create([
            'user_id' => $otherUser->id,
            'name' => 'private_other_user.mp4',
            'file_path' => 'uploads/private.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 10.0,
        ]);

        $plan['clips'][0]['media_id'] = $stolenMedia->id;

        $assembly = new TimelineAssemblyService(new EditPlanValidator(), new IntelligentCutService());

        $this->expectException(\RuntimeException::class);
        try {
            $assembly->assembleAndPersist($project, $plan, $job->id);
        } finally {
            // Rollback / preservation check: previous legacy timeline_state untouched
            $project->refresh();
            $this->assertEquals('legacy_1', $project->timeline_state['clips'][0]['id']);
        }
    }

    public function test_invalid_plan_is_rejected_without_touching_project(): void
    {
        [$user, $project, $job, $media, $plan] = $this->buildFixture();
        $plan['schema_version'] = '1.0'; // Invalid version

        $assembly = new TimelineAssemblyService(new EditPlanValidator(), new IntelligentCutService());

        $this->expectException(\InvalidArgumentException::class);
        try {
            $assembly->assembleAndPersist($project, $plan, $job->id);
        } finally {
            $project->refresh();
            $this->assertEquals('legacy_1', $project->timeline_state['clips'][0]['id']);
        }
    }
}
