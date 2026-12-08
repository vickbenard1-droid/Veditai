<?php

namespace App\Services\Editorial;

class QualityControlService
{
    public const AV_SYNC_TOLERANCE_MS = 80.0;

    /**
     * Compute a deterministic SHA-256 fingerprint of all material timeline elements.
     * Any edit to clips, cuts, broll, graphics, subtitles, audio, sections, or aspect_ratio
     * produces a new fingerprint and automatically invalidates prior export approvals.
     */
    public static function timelineFingerprint(array $timelineState): string
    {
        $material = [
            'clips' => $timelineState['clips'] ?? [],
            'removedSegments' => $timelineState['removedSegments'] ?? [],
            'broll' => $timelineState['broll'] ?? [],
            'graphics' => $timelineState['graphics'] ?? [],
            'subtitles' => $timelineState['subtitles'] ?? [],
            'audio' => $timelineState['audio'] ?? [],
            'sections' => $timelineState['sections'] ?? [],
            'aspect_ratio' => $timelineState['aspect_ratio'] ?? '16:9',
            'color_preset' => $timelineState['color_preset'] ?? 'natural',
        ];

        return hash('sha256', json_encode($material));
    }

    /**
     * Run all 11 mandatory V2.1 Quality Control checks on an assembled timeline_state.
     */
    public function evaluate(array $timelineState, array $analysisMeta = []): array
    {
        $checks = [
            $this->checkSpeechContinuity($timelineState),
            $this->checkAbruptCuts($timelineState),
            $this->checkJumpCuts($timelineState),
            $this->checkBrollPlacement($timelineState),
            $this->checkCaptionReadability($timelineState),
            $this->checkSafeZoneCompliance($timelineState),
            $this->checkShotColourConsistency($timelineState),
            $this->checkDialogueMusicBalance($timelineState),
            $this->checkAnimationTiming($timelineState),
            $this->checkBlackFrozenFrames($timelineState, $analysisMeta),
            $this->checkAudioVideoSync($timelineState, $analysisMeta),
        ];

        $hasCritical = false;
        $hasFail = false;
        $hasWarning = false;
        foreach ($checks as $c) {
            if ($c['severity'] === 'critical' || $c['blocks_export']) {
                $hasCritical = true;
            }
            if ($c['status'] === 'fail') {
                $hasFail = true;
            }
            if ($c['status'] === 'warning' || $c['status'] === 'requires_worker') {
                $hasWarning = true;
            }
        }

        $overall = ($hasCritical || $hasFail) ? 'fail' : ($hasWarning ? 'warning' : 'pass');

        return [
            'timeline_fingerprint' => self::timelineFingerprint($timelineState),
            'evaluated_at' => now('UTC')->toIso8601String(),
            'overall_status' => $overall,
            'blocks_export' => $hasCritical,
            'checks_count' => count($checks),
            'checks' => $checks,
        ];
    }

    protected function makeCheck(
        string $name,
        string $status,
        string $severity,
        float $confidence,
        array $timecodes,
        string $evidence,
        string $explanation,
        ?string $recommendation = null,
        bool $humanReview = false,
        bool $blocksExport = false
    ): array {
        return [
            'check' => $name,
            'status' => $status, // pass, warning, fail, requires_worker
            'severity' => $severity, // passed, low, medium, high, critical
            'confidence' => round($confidence, 3),
            'timecodes' => $timecodes,
            'evidence' => $evidence,
            'explanation' => $explanation,
            'recommended_correction' => $recommendation,
            'human_intervention_required' => $humanReview,
            'blocks_export' => $blocksExport,
        ];
    }

    protected function checkSpeechContinuity(array $tl): array
    {
        $clips = $tl['clips'] ?? [];
        if (empty($clips)) {
            return $this->makeCheck('speech_continuity', 'fail', 'critical', 1.0, [], 'No playable clips on timeline.', 'Timeline has zero clips.', 'Add at least one valid clip.', true, true);
        }
        $bad = [];
        foreach ($clips as $c) {
            if ((float) ($c['duration'] ?? 0) < 0.25) {
                $bad[] = (float) ($c['timeline_in'] ?? 0);
            }
        }
        if (!empty($bad)) {
            return $this->makeCheck('speech_continuity', 'warning', 'high', 0.85, $bad, 'Ultra-short clip fragment (< 0.25s) may interrupt speech.', 'Detected fragmented clip shorter than 0.25s.', 'Extend or merge adjacent speech clip.', true, false);
        }
        return $this->makeCheck('speech_continuity', 'pass', 'passed', 0.90, [], 'All clip durations support continuous speech.', 'No abrupt speech fragments detected.');
    }

    protected function checkAbruptCuts(array $tl): array
    {
        $clips = $tl['clips'] ?? [];
        $gaps = [];
        for ($i = 1; $i < count($clips); $i++) {
            $prevOut = (float) ($clips[$i - 1]['timeline_out'] ?? 0);
            $curIn = (float) ($clips[$i]['timeline_in'] ?? 0);
            if (abs($curIn - $prevOut) > 0.05) {
                $gaps[] = $curIn;
            }
        }
        if (!empty($gaps)) {
            return $this->makeCheck('abrupt_cuts', 'fail', 'high', 0.95, $gaps, 'Discontinuous timeline gap/overlap between consecutive clips.', 'Clips are not cleanly joined on the timeline.', 'Snap consecutive clips flush or apply a dissolve transition.', true, false);
        }
        return $this->makeCheck('abrupt_cuts', 'pass', 'passed', 0.92, [], 'Consecutive clips join cleanly.', 'No timeline discontinuities found.');
    }

    protected function checkJumpCuts(array $tl): array
    {
        $clips = $tl['clips'] ?? [];
        $broll = $tl['broll'] ?? [];
        $jumps = [];
        for ($i = 1; $i < count($clips); $i++) {
            $sameMedia = ($clips[$i]['media_id'] ?? $clips[$i]['mediaId'] ?? null) === ($clips[$i - 1]['media_id'] ?? $clips[$i - 1]['mediaId'] ?? null);
            $short = (float) ($clips[$i]['duration'] ?? 5) < 1.5;
            $tlIn = (float) ($clips[$i]['timeline_in'] ?? 0);
            $coveredByBroll = collect($broll)->contains(fn($b) => (float) $b['timeline_in'] <= $tlIn && (float) $b['timeline_out'] >= $tlIn);
            if ($sameMedia && $short && !$coveredByBroll) {
                $jumps[] = $tlIn;
            }
        }
        if (!empty($jumps)) {
            return $this->makeCheck('jump_cuts', 'warning', 'medium', 0.78, $jumps, 'Rapid same-source cut (< 1.5s) without B-roll coverage.', 'Potential unintended jump cut detected.', 'Cover with B-roll or apply a subtle punch-zoom.', true, false);
        }
        return $this->makeCheck('jump_cuts', 'pass', 'passed', 0.88, [], 'No unintended jump cuts detected.', 'Visual continuity between cuts looks clean.');
    }

    protected function checkBrollPlacement(array $tl): array
    {
        $broll = $tl['broll'] ?? [];
        $graphics = $tl['graphics'] ?? [];
        $conflicts = [];
        foreach ($broll as $b) {
            foreach ($graphics as $g) {
                if (($g['type'] ?? '') === 'speaker_id' && (float) $b['timeline_in'] < (float) ($g['timeline_out'] ?? 0) && (float) $b['timeline_out'] > (float) ($g['timeline_in'] ?? 0)) {
                    $conflicts[] = (float) $b['timeline_in'];
                }
            }
        }
        if (!empty($conflicts)) {
            return $this->makeCheck('b_roll_placement', 'warning', 'medium', 0.84, $conflicts, 'B-roll overlaps a speaker_id graphic.', 'B-roll cutaway hides the speaker while their identification graphic is shown.', 'Shift B-roll after speaker_id finishes.', true, false);
        }
        return $this->makeCheck('b_roll_placement', 'pass', 'passed', 0.90, [], 'B-roll placement does not obscure speaker IDs.', 'B-roll timing is aligned.');
    }

    protected function checkCaptionReadability(array $tl): array
    {
        $subs = $tl['subtitles'] ?? [];
        $issues = [];
        $prevEnd = 0.0;
        foreach ($subs as $s) {
            $start = (float) ($s['start'] ?? 0);
            $end = (float) ($s['end'] ?? 0);
            $cps = (float) ($s['cps'] ?? 0);
            if ($start < $prevEnd - 0.01 || $cps > CaptionIntelligenceService::MAX_CHARS_PER_SECOND || !empty($s['review_required'])) {
                $issues[] = $start;
            }
            $prevEnd = max($prevEnd, $end);
        }
        if (!empty($issues)) {
            return $this->makeCheck('caption_readability', 'warning', 'medium', 0.90, $issues, 'Caption overlap, high reading speed (> 20 CPS), or low-confidence text.', 'One or more captions require readability or confidence review.', 'Edit caption text or split long captions.', true, false);
        }
        return $this->makeCheck('caption_readability', 'pass', 'passed', 0.92, [], 'All captions meet timing and CPS rules.', 'Caption readability passed.');
    }

    protected function checkSafeZoneCompliance(array $tl): array
    {
        $aspect = (string) ($tl['aspect_ratio'] ?? '16:9');
        $graphicsSvc = new GraphicsIntelligenceService();
        $bad = [];
        foreach ($tl['graphics'] ?? [] as $g) {
            $res = $graphicsSvc->validateGraphic($g, $aspect);
            if (!$res['valid']) {
                $bad[] = (float) ($g['timeline_in'] ?? 0);
            }
        }
        if (!empty($bad)) {
            return $this->makeCheck('safe_zone_compliance', 'fail', 'high', 0.95, $bad, 'Graphic incompatible with project aspect ratio or safe zone.', 'One or more graphics violate safe-zone or aspect-ratio rules.', 'Switch template or adjust aspect-ratio layout.', true, false);
        }
        return $this->makeCheck('safe_zone_compliance', 'pass', 'passed', 0.95, [], "All graphics comply with {$aspect} safe zones.", 'Safe-zone compliance verified.');
    }

    protected function checkShotColourConsistency(array $tl): array
    {
        $preset = (string) ($tl['color_preset'] ?? '');
        if ($preset === '') {
            return $this->makeCheck('shot_colour_consistency', 'warning', 'low', 0.70, [], 'No unified color_preset defined.', 'Timeline lacks a consistent colour grading profile.', 'Select a colour preset for shot matching.', false, false);
        }
        return $this->makeCheck('shot_colour_consistency', 'pass', 'passed', 0.85, [], "Unified colour preset '{$preset}' applied.", 'Colour grading configuration is consistent.');
    }

    protected function checkDialogueMusicBalance(array $tl): array
    {
        $audio = $tl['audio'] ?? [];
        $gain = (float) ($audio['dialogue']['gain_db'] ?? 0.0);
        $musicVol = (float) ($audio['music']['volume_db'] ?? -16.0);
        $ducking = (bool) ($audio['ducking']['enabled'] ?? true);

        if ($gain > 12.0 || $musicVol > -4.0) {
            return $this->makeCheck('dialogue_music_balance', 'fail', 'critical', 0.95, [0.0], "Unsafe audio gain ({$gain} dB) or overpowering music ({$musicVol} dB).", 'Audio levels risk clipping or drowning out dialogue.', 'Lower music volume below -12 dB and keep dialogue gain <= +12 dB.', true, true);
        }
        if (!$ducking && !empty($audio['music']['media_id'])) {
            return $this->makeCheck('dialogue_music_balance', 'warning', 'medium', 0.80, [0.0], 'Background music present with automatic ducking disabled.', 'Music may compete with dialogue.', 'Enable automatic audio ducking.', true, false);
        }
        return $this->makeCheck('dialogue_music_balance', 'pass', 'passed', 0.92, [], 'Dialogue normalization and music ducking are within safe limits.', 'Audio balance verified.');
    }

    protected function checkAnimationTiming(array $tl): array
    {
        $graphics = $tl['graphics'] ?? [];
        $overlaps = [];
        for ($i = 1; $i < count($graphics); $i++) {
            $prevOut = (float) ($graphics[$i - 1]['timeline_out'] ?? ((float) ($graphics[$i - 1]['timeline_in'] ?? 0) + (float) ($graphics[$i - 1]['duration'] ?? 0)));
            $curIn = (float) ($graphics[$i]['timeline_in'] ?? 0);
            if ($curIn < $prevOut) {
                $overlaps[] = $curIn;
            }
        }
        if (!empty($overlaps)) {
            return $this->makeCheck('animation_timing', 'warning', 'medium', 0.88, $overlaps, 'Overlapping graphics animations detected.', 'Two graphics overlap on the timeline.', 'Stagger graphic timeline_in positions.', true, false);
        }
        return $this->makeCheck('animation_timing', 'pass', 'passed', 0.92, [], 'No overlapping graphics animations.', 'Animation timing passed.');
    }

    protected function checkBlackFrozenFrames(array $tl, array $analysisMeta): array
    {
        if (!array_key_exists('black_frames', $analysisMeta)) {
            return $this->makeCheck('black_frozen_frames', 'requires_worker', 'low', 0.0, [], 'Frame-level black/frozen analysis requires external FFmpeg worker.', 'Server-side frame inspection is unavailable on shared hosting.', 'Run external render worker QC before final master.', false, false);
        }
        $hits = $analysisMeta['black_frames'] ?? [];
        if (!empty($hits)) {
            return $this->makeCheck('black_frozen_frames', 'fail', 'high', 0.94, $hits, 'Unexpected black/frozen frames detected.', 'Blank or frozen frames detected outside intentional fades.', 'Trim affected frames.', true, false);
        }
        return $this->makeCheck('black_frozen_frames', 'pass', 'passed', 0.95, [], 'Zero unexpected black or frozen frames.', 'Visual frame integrity passed.');
    }

    protected function checkAudioVideoSync(array $tl, array $analysisMeta): array
    {
        if (!array_key_exists('av_drift_ms', $analysisMeta)) {
            return $this->makeCheck('audio_video_sync', 'requires_worker', 'low', 0.0, [], 'A/V stream drift measurement requires external FFmpeg worker.', 'Exact A/V drift cannot be measured without FFprobe/FFmpeg.', 'Verify A/V sync on external render worker.', false, false);
        }
        $drift = abs((float) $analysisMeta['av_drift_ms']);
        if ($drift >= self::AV_SYNC_TOLERANCE_MS) {
            return $this->makeCheck('audio_video_sync', 'fail', 'critical', 0.96, [0.0], "Measured A/V drift {$drift}ms exceeds 80ms tolerance.", 'Audio and video streams are out of sync.', 'Re-mux or re-align audio stream on render worker.', true, true);
        }
        return $this->makeCheck('audio_video_sync', 'pass', 'passed', 0.95, [], "Measured A/V drift {$drift}ms is within < 80ms tolerance.", 'Audio/video synchronization passed.');
    }
}
