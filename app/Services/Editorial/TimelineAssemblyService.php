<?php

namespace App\Services\Editorial;

use App\Models\MediaFile;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

class TimelineAssemblyService
{
    protected GraphicsIntelligenceService $graphicsService;
    protected CaptionIntelligenceService $captionService;
    protected AudioPostProductionService $audioService;

    public function __construct(
        protected EditPlanValidator $validator,
        protected IntelligentCutService $cutService,
        ?GraphicsIntelligenceService $graphicsService = null,
        ?CaptionIntelligenceService $captionService = null,
        ?AudioPostProductionService $audioService = null
    ) {
        $this->graphicsService = $graphicsService ?? new GraphicsIntelligenceService();
        $this->captionService = $captionService ?? new CaptionIntelligenceService();
        $this->audioService = $audioService ?? new AudioPostProductionService();
    }

    /**
     * Validate a V2.1 Edit Plan, verify media ownership, apply confidence-based cuts,
     * assemble a backward-compatible multi-track timeline_state, capture a recoverable snapshot,
     * and persist atomically to projects.timeline_state.
     */
    public function assembleAndPersist(Project $project, array $plan, ?int $editJobId = null): array
    {
        $validation = $this->validator->validate($plan);
        if (!$validation['valid']) {
            throw new \InvalidArgumentException('Invalid Edit Plan: ' . implode(' ', $validation['errors']));
        }

        // Validate every referenced media_id belongs to the project owner
        $referencedMediaIds = collect($plan['clips'] ?? [])->pluck('media_id')
            ->merge(collect($plan['b_roll'] ?? [])->pluck('media_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $ownedMedia = MediaFile::whereIn('id', $referencedMediaIds)
            ->where('user_id', $project->user_id)
            ->get()
            ->keyBy('id');

        foreach ($referencedMediaIds as $mid) {
            if (!$ownedMedia->has($mid)) {
                throw new \RuntimeException("Unauthorized or missing media_id {$mid} for project owner.");
            }
        }

        // Apply deterministic confidence-based cutting
        $cutResult = $this->cutService->evaluateAndApplyCuts($plan, $editJobId);

        // Deduplicate clips & compute sequential non-overlapping timeline positions
        $seenKeys = [];
        $assembledClips = [];
        $cursor = 0.0;

        foreach ($cutResult['clips'] as $idx => $clip) {
            $mid = (int) $clip['media_id'];
            $sIn = round((float) $clip['source_in'], 3);
            $sOut = round((float) $clip['source_out'], 3);
            if ($sOut <= $sIn) {
                continue;
            }
            $dedupKey = "{$mid}:{$sIn}:{$sOut}";
            if (isset($seenKeys[$dedupKey])) {
                continue;
            }
            $seenKeys[$dedupKey] = true;

            $dur = round($sOut - $sIn, 3);
            $media = $ownedMedia->get($mid);

            $assembledClips[] = [
                'id' => (string) ($clip['clip_id'] ?? ('clip_' . ($idx + 1))),
                'clip_id' => (string) ($clip['clip_id'] ?? ('clip_' . ($idx + 1))),
                'section_id' => $clip['section_id'] ?? null,
                'mediaId' => $mid,
                'media_id' => $mid,
                'name' => $media?->name ?? "Clip {$mid}",
                'url' => "/media-stream/{$mid}",
                'track' => $clip['track'] ?? 'video_main',
                'start' => $sIn,
                'end' => $sOut,
                'source_in' => $sIn,
                'source_out' => $sOut,
                'duration' => $dur,
                'timeline_in' => round($cursor, 3),
                'timeline_out' => round($cursor + $dur, 3),
                'transition' => $clip['transition_out'] ?? 'cut',
                'transition_in' => $clip['transition_in'] ?? 'none',
                'transition_out' => $clip['transition_out'] ?? 'cut',
                'reversible' => true,
            ];
            $cursor += $dur;
        }

        if (empty($assembledClips)) {
            throw new \InvalidArgumentException('Assembled timeline contains no valid playable clips.');
        }

        // Assemble B-roll overlay track
        $brollTrack = [];
        foreach ($plan['b_roll'] ?? [] as $bIdx => $b) {
            $bMid = (int) $b['media_id'];
            $bIn = round((float) ($b['source_in'] ?? 0), 3);
            $bOut = round((float) ($b['source_out'] ?? 0), 3);
            if ($bOut <= $bIn) {
                continue;
            }
            $bDur = round($bOut - $bIn, 3);
            $bTlIn = round(max(0.0, (float) ($b['timeline_in'] ?? 0)), 3);
            $brollTrack[] = [
                'id' => 'broll_' . ($bIdx + 1),
                'mediaId' => $bMid,
                'media_id' => $bMid,
                'track' => 'b_roll_1',
                'source_in' => $bIn,
                'source_out' => $bOut,
                'duration' => $bDur,
                'timeline_in' => $bTlIn,
                'timeline_out' => round($bTlIn + $bDur, 3),
                'reason' => $b['reason'] ?? '',
            ];
        }

        $previousTimeline = is_array($project->timeline_state) ? $project->timeline_state : null;

        $aspectRatio = (string) ($plan['output']['aspect_ratio'] ?? '16:9');
        $graphics = !empty($plan['graphics'])
            ? $plan['graphics']
            : $this->graphicsService->recommendForPlan($plan);

        $captionBundle = $this->captionService->buildCaptionsFromTranscript(
            $plan['captions']['segments'] ?? [],
            [
                'style' => $plan['captions']['style'] ?? ($aspectRatio === '9:16' ? 'social_media_bold' : 'clean_professional'),
                'aspect_ratio' => $aspectRatio,
            ]
        );

        $audioPlan = $this->audioService->buildAudioPlan([
            'dialogue_norm_lufs' => $plan['audio']['dialogue_norm_lufs'] ?? -16.0,
            'noise_reduction' => (bool) ($plan['audio']['noise_reduction'] ?? true),
            'music_mood' => $plan['audio']['music_mood'] ?? 'subtle_ambient',
            'duck_target_db' => $plan['audio']['music_duck_db'] ?? -22.0,
        ]);

        $timelineState = [
            // Backward-compatible Studio keys
            'clips' => $assembledClips,
            'style' => $plan['profile'],
            'color_preset' => $plan['visual_treatment']['color_preset'] ?? 'natural',
            'aspect_ratio' => $aspectRatio,
            'subtitles' => $captionBundle['segments'],
            'audio' => $audioPlan,

            // V2.1 Editorial Intelligence extensions
            'schema_version' => EditPlanValidator::SCHEMA_VERSION,
            'profile' => $plan['profile'],
            'narrative_structure' => $plan['narrative_structure'],
            'intensity' => $plan['intensity'],
            'sections' => $plan['sections'] ?? [],
            'broll' => $brollTrack,
            'graphics' => $graphics,
            'captions_meta' => [
                'template_id' => $plan['captions']['template_id'] ?? 'caption_highlight_v1',
                'style' => $captionBundle['style'],
                'style_config' => $captionBundle['style_config'],
                'safe_zone' => $captionBundle['safe_zone'],
            ],
            'removedSegments' => $cutResult['removedSegments'],
            'reviewCuts' => $cutResult['reviewCuts'],
            'reviewState' => [
                'status' => 'pending_review',
                'approved_at' => null,
                'edit_job_id' => $editJobId,
            ],
            'previousSnapshot' => $previousTimeline ? [
                'captured_at' => now('UTC')->toIso8601String(),
                'clips_count' => count($previousTimeline['clips'] ?? []),
                'timeline_state' => $previousTimeline,
            ] : null,
        ];

        // Persist atomically; rollback preserves previous timeline_state on any DB failure
        DB::transaction(function () use ($project, $timelineState) {
            $project->timeline_state = $timelineState;
            $project->save();
        });

        return $timelineState;
    }
}
