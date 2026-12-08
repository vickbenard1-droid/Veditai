<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\Project;
use App\Models\User;
use App\Models\VideoAnalysis;
use App\Services\Editorial\EditorialDirectorService;
use App\Services\Editorial\EditPlanValidator;
use App\Services\Editorial\FootageIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialStage1Test extends TestCase
{
    use RefreshDatabase;

    private function seedMultiClipProject(): array
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'name' => 'Documentary Story']);

        $take1 = MediaFile::create([
            'user_id' => $user->id,
            'name' => 'interview_take1.mp4',
            'file_path' => 'uploads/interview_take1.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 30.0,
        ]);

        $take2 = MediaFile::create([
            'user_id' => $user->id,
            'name' => 'interview_take2.mp4',
            'file_path' => 'uploads/interview_take2.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 28.0,
        ]);

        $broll = MediaFile::create([
            'user_id' => $user->id,
            'name' => 'studio_broll_01.mp4',
            'file_path' => 'uploads/studio_broll_01.mp4',
            'mime_type' => 'video/mp4',
            'duration' => 10.0,
        ]);

        VideoAnalysis::create([
            'media_file_id' => $take1->id,
            'user_id' => $user->id,
            'duration' => 30.0,
            'width' => 1920,
            'height' => 1080,
            'fps' => 30.0,
            'silences_json' => [
                ['start' => 0.0, 'end' => 2.4],   // 2.4s dead_air (conf 0.92)
                ['start' => 12.0, 'end' => 13.1], // 1.1s emotional_pause (conf 0.65)
                ['start' => 20.0, 'end' => 20.5], // 0.5s natural_breathing (conf 0.45)
            ],
            'speech_segments_json' => [
                ['start' => 2.4, 'end' => 3.4],   // 1.0s short burst
                ['start' => 5.0, 'end' => 28.0],  // 1.6s gap -> false_start candidate (conf 0.88)
            ],
            'scenes_json' => [['time' => 0.0], ['time' => 15.0]],
            'black_frames_json' => [],
            'status' => 'completed',
        ]);

        return [$project, [$take1, $take2, $broll]];
    }

    public function test_footage_intelligence_indexes_full_project_and_preserves_original_media(): void
    {
        [$project, $mediaFiles] = $this->seedMultiClipProject();
        $svc = new FootageIntelligenceService();

        $index = $svc->analyzeProjectFootage($project->id, $mediaFiles);

        $this->assertEquals($project->id, $index['project_id']);
        $this->assertEquals(3, $index['clip_count']);
        $this->assertEquals(68.0, $index['total_source_duration_sec']);
        $this->assertCount(2, $index['relationships']['a_roll_media_ids']);
        $this->assertCount(1, $index['relationships']['b_roll_media_ids']);
        $this->assertCount(1, $index['relationships']['repeated_take_groups']);
        $this->assertEquals('interview', $index['relationships']['repeated_take_groups'][0]['stem']);

        // Original media records remain 100% untouched
        $this->assertEquals(3, MediaFile::count());
    }

    public function test_all_nine_narrative_profiles_generate_distinct_valid_v21_plans(): void
    {
        [$project, $mediaFiles] = $this->seedMultiClipProject();
        $index = (new FootageIntelligenceService())->analyzeProjectFootage($project->id, $mediaFiles);
        $director = new EditorialDirectorService(new EditPlanValidator());

        $seenStructures = [];
        foreach (EditPlanValidator::VALID_PROFILES as $profile) {
            $plan = $director->generateEditPlan($index, ['profile' => $profile, 'intensity' => 'balanced']);
            $this->assertTrue($plan['validation']['valid'], "Profile '{$profile}' failed validation: " . implode('; ', $plan['validation']['errors']));
            $this->assertEquals('2.1', $plan['schema_version']);
            $this->assertEquals($profile, $plan['profile']);
            $this->assertTrue($plan['review_required']);
            $this->assertNotEmpty($plan['b_roll']);
            $seenStructures[$plan['narrative_structure']] = true;
        }

        // All 9 profiles have distinct narrative structures
        $this->assertCount(9, $seenStructures);
    }

    public function test_intensity_levels_and_confidence_safety_rules(): void
    {
        [$project, $mediaFiles] = $this->seedMultiClipProject();
        $index = (new FootageIntelligenceService())->analyzeProjectFootage($project->id, $mediaFiles);
        $director = new EditorialDirectorService(new EditPlanValidator());

        // Conservative (threshold 0.94): dead_air (0.92) & false_start (0.88) are NOT auto-applied
        $conservative = $director->generateEditPlan($index, ['profile' => 'documentary', 'intensity' => 'conservative']);
        $this->assertTrue($conservative['validation']['valid']);
        foreach ($conservative['proposed_cuts'] as $cut) {
            $this->assertFalse($cut['auto_apply']);
            $this->assertTrue($cut['reversible']);
        }

        // Balanced (threshold 0.88): dead_air (0.92) & false_start (0.88) ARE auto-applied; emotional_pause & natural_breathing are NEVER auto-applied
        $balanced = $director->generateEditPlan($index, ['profile' => 'documentary', 'intensity' => 'balanced']);
        $this->assertTrue($balanced['validation']['valid']);
        $byCat = collect($balanced['proposed_cuts'])->keyBy('category');
        $this->assertTrue($byCat['dead_air']['auto_apply']);
        $this->assertTrue($byCat['false_start']['auto_apply']);
        $this->assertFalse($byCat['emotional_pause']['auto_apply']);
        $this->assertTrue($byCat['emotional_pause']['review_recommended']);
        $this->assertFalse($byCat['natural_breathing']['auto_apply']);

        // Aggressive (threshold 0.85): still NEVER auto-applies protected categories
        $aggressive = $director->generateEditPlan($index, ['profile' => 'social_media', 'intensity' => 'aggressive']);
        $this->assertTrue($aggressive['validation']['valid']);
        $aggByCat = collect($aggressive['proposed_cuts'])->keyBy('category');
        $this->assertFalse($aggByCat['emotional_pause']['auto_apply']);
        $this->assertFalse($aggByCat['natural_breathing']['auto_apply']);
    }

    public function test_validator_rejects_unsafe_auto_apply_and_invalid_schema(): void
    {
        $validator = new EditPlanValidator();

        $unsafePlan = [
            'schema_version' => '2.1',
            'project_id' => 1,
            'profile' => 'documentary',
            'narrative_structure' => 'thematic_arc',
            'intensity' => 'aggressive',
            'output' => ['aspect_ratio' => '16:9'],
            'sections' => [['section_id' => 'sec_1', 'role' => 'cold_open']],
            'clips' => [['clip_id' => 'c_1', 'media_id' => 1, 'source_in' => 0, 'source_out' => 5, 'reversible' => true]],
            'proposed_cuts' => [
                [
                    'media_id' => 1,
                    'source_in' => 1.0,
                    'source_out' => 2.0,
                    'category' => 'emotional_pause',
                    'reason' => 'Pause',
                    'confidence' => 0.95,
                    'auto_apply' => true, // FORBIDDEN: protected category
                    'review_recommended' => false,
                    'reversible' => true,
                ],
                [
                    'media_id' => 1,
                    'source_in' => 3.0,
                    'source_out' => 4.0,
                    'category' => 'dead_air',
                    'reason' => 'Low confidence',
                    'confidence' => 0.70,
                    'auto_apply' => true, // FORBIDDEN: confidence < 0.85
                    'review_recommended' => false,
                    'reversible' => true,
                ],
            ],
        ];

        $result = $validator->validate($unsafePlan);
        $this->assertFalse($result['valid']);
        $this->assertCount(2, $result['errors']);
    }
}
