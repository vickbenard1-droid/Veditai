<?php

namespace App\Services\Editorial;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;

class EditorialDirectorService
{
    public function __construct(protected EditPlanValidator $validator) {}

    /**
     * All 9 supported narrative editing profiles (distinct structures, never one rigid template).
     */
    public static function narrativeProfiles(): array
    {
        return [
            'documentary' => [
                'narrative_structure' => 'thematic_arc',
                'section_roles' => ['cold_open', 'thematic_a_roll', 'supporting_b_roll', 'emotional_resolution'],
                'default_aspect_ratio' => '16:9',
                'color_preset' => 'documentary',
                'music_mood' => 'cinematic_minimal',
                'transition' => 'dissolve',
                'graphic_type' => 'lower_third',
            ],
            'interview' => [
                'narrative_structure' => 'qa_continuity',
                'section_roles' => ['context_intro', 'qa_exchange', 'key_takeaway'],
                'default_aspect_ratio' => '16:9',
                'color_preset' => 'natural',
                'music_mood' => 'subtle_ambient',
                'transition' => 'dissolve',
                'graphic_type' => 'speaker_id',
            ],
            'educational' => [
                'narrative_structure' => 'modular_steps',
                'section_roles' => ['outcome_preview', 'step_module', 'recap'],
                'default_aspect_ratio' => '16:9',
                'color_preset' => 'natural',
                'music_mood' => 'clean_focus',
                'transition' => 'dissolve',
                'graphic_type' => 'section_heading',
            ],
            'corporate' => [
                'narrative_structure' => 'value_proposition',
                'section_roles' => ['brand_opening', 'value_proposition', 'proof_points', 'branded_closing'],
                'default_aspect_ratio' => '16:9',
                'color_preset' => 'corporate',
                'music_mood' => 'corporate_uplift',
                'transition' => 'dissolve',
                'graphic_type' => 'lower_third',
            ],
            'promotional' => [
                'narrative_structure' => 'hook_benefit_cta',
                'section_roles' => ['high_impact_hook', 'benefit_montage', 'social_proof', 'urgent_cta'],
                'default_aspect_ratio' => '16:9',
                'color_preset' => 'commercial',
                'music_mood' => 'energetic_commercial',
                'transition' => 'slideleft',
                'graphic_type' => 'callout',
            ],
            'event_coverage' => [
                'narrative_structure' => 'chronological_highlights',
                'section_roles' => ['atmosphere_establishing', 'chronological_highlights', 'speaker_moments', 'montage_outro'],
                'default_aspect_ratio' => '16:9',
                'color_preset' => 'vibrant',
                'music_mood' => 'upbeat_event',
                'transition' => 'zoomin',
                'graphic_type' => 'opening_title',
            ],
            'podcast' => [
                'narrative_structure' => 'conversational_flow',
                'section_roles' => ['highlight_cold_open', 'multi_speaker_conversation', 'outro'],
                'default_aspect_ratio' => '16:9',
                'color_preset' => 'natural',
                'music_mood' => 'lofi_subtle',
                'transition' => 'cut',
                'graphic_type' => 'speaker_id',
            ],
            'social_media' => [
                'narrative_structure' => 'pattern_interrupt_loop',
                'section_roles' => ['pattern_interrupt', 'fast_payoff', 'caption_cta'],
                'default_aspect_ratio' => '9:16',
                'color_preset' => 'vibrant',
                'music_mood' => 'trending_upbeat',
                'transition' => 'cut',
                'graphic_type' => 'animated_caption',
            ],
            'music_video' => [
                'narrative_structure' => 'beat_aligned_visual_arc',
                'section_roles' => ['visual_intro', 'verse_build', 'chorus_energy', 'visual_climax'],
                'default_aspect_ratio' => '16:9',
                'color_preset' => 'cinematic',
                'music_mood' => 'original_track',
                'transition' => 'fadeblack',
                'graphic_type' => 'opening_title',
            ],
        ];
    }

    /**
     * Minimum confidence required to auto-apply eligible cuts under each intensity level.
     */
    public static function intensityThresholds(): array
    {
        return [
            'conservative' => 0.94,
            'balanced' => 0.88,
            'aggressive' => 0.85, // Never drops below global safety floor 0.85
        ];
    }

    /**
     * Generate a complete, validated V2.1 Edit Plan across the entire project's footage_index.
     */
    public function generateEditPlan(array $footageIndex, array $options = []): array
    {
        $profiles = self::narrativeProfiles();
        $profile = in_array($options['profile'] ?? null, EditPlanValidator::VALID_PROFILES, true)
            ? $options['profile']
            : 'documentary';
        $profileCfg = $profiles[$profile];

        $intensity = in_array($options['intensity'] ?? null, EditPlanValidator::VALID_INTENSITIES, true)
            ? $options['intensity']
            : 'balanced';
        $threshold = max(
            EditPlanValidator::AUTO_APPLY_CONFIDENCE_THRESHOLD,
            self::intensityThresholds()[$intensity]
        );

        $projectId = (int) ($footageIndex['project_id'] ?? $options['project_id'] ?? 1);
        $aspectRatio = $options['aspect_ratio'] ?? $profileCfg['default_aspect_ratio'];
        $targetDuration = isset($options['target_duration_sec']) ? (float) $options['target_duration_sec'] : null;
        $platform = $options['platform'] ?? ($aspectRatio === '9:16' ? 'instagram_reels' : 'youtube');

        $allClips = $footageIndex['clips'] ?? [];
        $aRoll = array_values(array_filter($allClips, fn($c) => ($c['role'] ?? 'a_roll') === 'a_roll'));
        $bRoll = array_values(array_filter($allClips, fn($c) => ($c['role'] ?? '') === 'b_roll'));
        if (empty($aRoll)) {
            $aRoll = $allClips;
        }

        // Build non-destructive timeline clips & sections across the entire project
        $timelineClips = [];
        $sections = [];
        $proposedCuts = [];
        $bRollPlacements = [];
        $cursor = 0.0;
        $roleList = $profileCfg['section_roles'];

        foreach ($aRoll as $idx => $clip) {
            $dur = max(0.5, (float) ($clip['duration'] ?? 5.0));
            $sourceIn = 0.0;
            $sourceOut = $dur;

            if ($targetDuration && ($cursor + ($sourceOut - $sourceIn)) > $targetDuration) {
                $remaining = round($targetDuration - $cursor, 3);
                if ($remaining < 0.5) {
                    break;
                }
                $sourceOut = round($sourceIn + $remaining, 3);
            }

            $secRole = $roleList[$idx % count($roleList)];
            $secId = 'sec_' . ($idx + 1);
            $clipLen = round($sourceOut - $sourceIn, 3);

            $sections[] = [
                'section_id' => $secId,
                'role' => $secRole,
                'timeline_in' => round($cursor, 3),
                'timeline_out' => round($cursor + $clipLen, 3),
                'intent' => "Deliver {$secRole} beat for {$profile} narrative",
            ];

            $timelineClips[] = [
                'clip_id' => 'c_' . ($idx + 1),
                'section_id' => $secId,
                'media_id' => (int) $clip['media_id'],
                'track' => 'video_main',
                'source_in' => $sourceIn,
                'source_out' => $sourceOut,
                'timeline_in' => round($cursor, 3),
                'transition_in' => $idx === 0 ? 'none' : $profileCfg['transition'],
                'transition_out' => $profileCfg['transition'],
                'confidence' => 0.92,
                'evidence' => 'Selected from full-project footage index for narrative continuity',
                'reversible' => true,
            ];

            // Evaluate cut candidates using confidence-based rules + intensity threshold
            foreach ($clip['cut_candidates'] ?? [] as $cand) {
                $cat = (string) ($cand['category'] ?? 'dead_air');
                $conf = (float) ($cand['confidence'] ?? 0.5);
                $isProtected = in_array($cat, EditPlanValidator::PROTECTED_CATEGORIES, true);
                $isEligible = in_array($cat, EditPlanValidator::AUTO_CUT_ELIGIBLE_CATEGORIES, true);

                $autoApply = !$isProtected && $isEligible && $conf >= $threshold;
                $reviewRecommended = !$autoApply && $conf >= 0.55;

                $proposedCuts[] = [
                    'cut_id' => $cand['cut_id'] ?? ('cut_' . count($proposedCuts) + 1),
                    'media_id' => (int) $cand['media_id'],
                    'source_in' => round((float) $cand['source_in'], 3),
                    'source_out' => round((float) $cand['source_out'], 3),
                    'category' => $cat,
                    'reason' => (string) ($cand['reason'] ?? 'Editorial cut candidate'),
                    'evidence' => (string) ($cand['evidence'] ?? 'Detected during footage intelligence analysis'),
                    'confidence' => round($conf, 3),
                    'auto_apply' => $autoApply,
                    'review_recommended' => $reviewRecommended,
                    'reversible' => true,
                ];
            }

            $cursor += $clipLen;
        }

        // Place supporting B-roll clips over A-roll without destroying A-roll audio
        foreach ($bRoll as $bIdx => $bClip) {
            if ($cursor <= 1.0) {
                break;
            }
            $bDur = min(4.0, max(1.0, (float) ($bClip['duration'] ?? 3.0)));
            $tlIn = round(min(max(0.0, $cursor - $bDur), ($bIdx + 1) * 3.0), 3);
            $bRollPlacements[] = [
                'media_id' => (int) $bClip['media_id'],
                'source_in' => 0.0,
                'source_out' => round($bDur, 3),
                'timeline_in' => $tlIn,
                'confidence' => 0.87,
                'reason' => 'Supporting B-roll cutaway aligned with A-roll progression',
            ];
        }

        $plan = [
            'schema_version' => EditPlanValidator::SCHEMA_VERSION,
            'project_id' => $projectId,
            'profile' => $profile,
            'narrative_structure' => $profileCfg['narrative_structure'],
            'intensity' => $intensity,
            'output' => [
                'aspect_ratio' => $aspectRatio,
                'target_duration_sec' => $targetDuration ?? round($cursor, 3),
                'platform' => $platform,
            ],
            'sections' => $sections,
            'clips' => $timelineClips,
            'proposed_cuts' => $proposedCuts,
            'b_roll' => $bRollPlacements,
            'graphics' => [
                [
                    'graphic_id' => 'g_1',
                    'template_id' => $profileCfg['graphic_type'] . '_v1',
                    'type' => $profileCfg['graphic_type'],
                    'timeline_in' => 1.0,
                    'duration' => 3.5,
                    'aspect_ratio' => $aspectRatio,
                    'props' => [
                        'title' => $options['title'] ?? 'Vedit Studio Production',
                        'subtitle' => ucfirst(str_replace('_', ' ', $profile)),
                    ],
                ],
            ],
            'captions' => [
                'template_id' => 'caption_highlight_v1',
                'segments' => [],
            ],
            'visual_treatment' => [
                'color_preset' => $profileCfg['color_preset'],
                'shot_match' => true,
                'preserve_skin_tones' => true,
            ],
            'audio' => [
                'dialogue_norm_lufs' => -16,
                'noise_reduction' => true,
                'music_mood' => $profileCfg['music_mood'],
                'music_duck_db' => -14,
            ],
            'review_required' => true,
        ];

        $validation = $this->validator->validate($plan);
        $plan['validation'] = $validation;

        return $plan;
    }
}
