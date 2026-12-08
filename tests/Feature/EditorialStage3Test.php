<?php

namespace Tests\Feature;

use App\Services\Editorial\AudioPostProductionService;
use App\Services\Editorial\CaptionIntelligenceService;
use App\Services\Editorial\GraphicsIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialStage3Test extends TestCase
{
    use RefreshDatabase;

    public function test_graphics_catalogue_has_all_eleven_templates_and_validates_parameters(): void
    {
        $svc = new GraphicsIntelligenceService();
        $catalogue = $svc->catalogue();

        $required = [
            'opening_title', 'lower_third', 'speaker_id', 'designation_badge',
            'section_heading', 'callout', 'infographic', 'logo_animation',
            'closing_screen', 'animated_caption', 'brand_kit',
        ];

        foreach ($required as $key) {
            $this->assertArrayHasKey($key, $catalogue, "Missing graphics template '{$key}'.");
        }

        // Profile-aware recommendation for interview -> speaker_id & designation_badge
        $recs = $svc->recommendForPlan([
            'profile' => 'interview',
            'output' => ['aspect_ratio' => '16:9'],
        ], ['title' => 'Founder Interview']);

        $types = collect($recs)->pluck('type')->all();
        $this->assertContains('speaker_id', $types);
        $this->assertContains('designation_badge', $types);
        $this->assertEquals('graphics_1', $recs[0]['track']);
        $this->assertTrue($recs[0]['editable']);

        // Invalid template rejected
        $bad = $svc->validateGraphic(['type' => 'nonexistent_tpl', 'timeline_in' => 0, 'duration' => 3], '16:9');
        $this->assertFalse($bad['valid']);

        // Editing graphic updates props and invalidates prior export approval
        $timeline = [
            'aspect_ratio' => '16:9',
            'graphics' => $recs,
            'reviewState' => ['status' => 'approved', 'approved_at' => now()->toIso8601String()],
        ];
        $updated = $svc->updateGraphicInTimeline($timeline, 'g_1', ['props' => ['title' => 'Updated Title']]);
        $this->assertEquals('Updated Title', $updated['graphics'][0]['props']['title']);
        $this->assertEquals('pending_review', $updated['reviewState']['status']);
        $this->assertNull($updated['reviewState']['approved_at']);
    }

    public function test_caption_intelligence_preserves_original_flags_low_confidence_and_supports_all_six_styles(): void
    {
        $svc = new CaptionIntelligenceService();
        $styles = CaptionIntelligenceService::captionStyles();

        foreach (['clean_professional', 'cinematic', 'social_media_bold', 'minimal', 'documentary', 'karaoke_highlight'] as $s) {
            $this->assertArrayHasKey($s, $styles);
        }

        $bundle = $svc->buildCaptionsFromTranscript([
            ['start' => 0.5, 'end' => 3.5, 'text' => 'welcome to vedit studio', 'speaker' => 'Speaker 1', 'confidence' => 0.96],
            ['start' => 4.0, 'end' => 6.0, 'text' => 'mumbled unclear phrase', 'speaker' => 'Speaker 1', 'confidence' => 0.58],
        ], ['style' => 'social_media_bold', 'aspect_ratio' => '9:16']);

        $this->assertEquals('social_media_bold', $bundle['style']);
        $this->assertEquals(0.22, $bundle['safe_zone']['bottom']); // 9:16 safe zone
        $this->assertCount(2, $bundle['segments']);

        // Original transcript preserved alongside polished text
        $this->assertEquals('welcome to vedit studio', $bundle['segments'][0]['original_text']);
        $this->assertEquals('Welcome to vedit studio.', $bundle['segments'][0]['text']);
        $this->assertFalse($bundle['segments'][0]['review_required']);

        // Low-confidence caption flagged for review
        $this->assertTrue($bundle['segments'][1]['review_required']);

        // Style update invalidates export approval
        $timeline = [
            'captions_meta' => ['style' => 'social_media_bold'],
            'reviewState' => ['status' => 'approved', 'approved_at' => now()->toIso8601String()],
        ];
        $updated = $svc->updateCaptionStyle($timeline, 'karaoke_highlight');
        $this->assertEquals('karaoke_highlight', $updated['captions_meta']['style']);
        $this->assertEquals('pending_review', $updated['reviewState']['status']);
    }

    public function test_audio_post_production_validates_ducking_reversibility_and_rejects_unsafe_gain(): void
    {
        $svc = new AudioPostProductionService();

        $plan = $svc->buildAudioPlan([
            'music_mood' => 'cinematic_minimal',
            'music_volume_db' => -18.0,
            'ducking_enabled' => true,
            'duck_target_db' => -24.0,
            'duck_reduction_db' => 12.0,
            'attack_ms' => 100,
            'release_ms' => 400,
        ]);

        $this->assertTrue($plan['reversible']);
        $this->assertTrue($plan['tracks_separated']);
        $this->assertTrue($plan['ducking']['enabled']);
        $this->assertEquals(12.0, $plan['ducking']['reduction_db']);

        // User can disable ducking & adjust music level; invalidates prior approval
        $timeline = [
            'audio' => $plan,
            'reviewState' => ['status' => 'approved', 'approved_at' => now()->toIso8601String()],
        ];
        $updated = $svc->updateAudioSettings($timeline, ['ducking_enabled' => false, 'music_volume_db' => -12.0]);
        $this->assertFalse($updated['audio']['ducking']['enabled']);
        $this->assertEquals(-12.0, $updated['audio']['music']['volume_db']);
        $this->assertEquals('pending_review', $updated['reviewState']['status']);

        // Unsafe gain (+30 dB) is rejected
        $this->expectException(\InvalidArgumentException::class);
        $svc->buildAudioPlan(['dialogue_gain_db' => 30.0]);
    }
}
