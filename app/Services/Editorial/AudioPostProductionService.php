<?php

namespace App\Services\Editorial;

class AudioPostProductionService
{
    /**
     * Build a validated, reversible audio post-production specification with configurable
     * dialogue enhancement, background music placement, and automatic ducking.
     */
    public function buildAudioPlan(array $options = []): array
    {
        $duckingEnabled = array_key_exists('ducking_enabled', $options) ? (bool) $options['ducking_enabled'] : true;
        $musicVolumeDb = isset($options['music_volume_db']) ? (float) $options['music_volume_db'] : -16.0;
        $dialogueGainDb = isset($options['dialogue_gain_db']) ? (float) $options['dialogue_gain_db'] : 0.0;
        $duckTargetDb = isset($options['duck_target_db']) ? (float) $options['duck_target_db'] : -22.0;
        $duckReductionDb = isset($options['duck_reduction_db']) ? (float) $options['duck_reduction_db'] : 10.0;
        $attackMs = isset($options['attack_ms']) ? (int) $options['attack_ms'] : 120;
        $releaseMs = isset($options['release_ms']) ? (int) $options['release_ms'] : 450;
        $fadeInSec = isset($options['fade_in_sec']) ? (float) $options['fade_in_sec'] : 1.0;
        $fadeOutSec = isset($options['fade_out_sec']) ? (float) $options['fade_out_sec'] : 1.5;

        $plan = [
            'reversible' => true,
            'tracks_separated' => true,
            'dialogue' => [
                'enhance' => (bool) ($options['dialogue_enhance'] ?? true),
                'noise_reduction' => (bool) ($options['noise_reduction'] ?? true),
                'normalize_lufs' => (float) ($options['dialogue_norm_lufs'] ?? -16.0),
                'gain_db' => $dialogueGainDb,
            ],
            'music' => [
                'mood' => (string) ($options['music_mood'] ?? 'subtle_ambient'),
                'media_id' => isset($options['music_media_id']) ? (int) $options['music_media_id'] : null,
                'volume_db' => $musicVolumeDb,
                'fade_in_sec' => $fadeInSec,
                'fade_out_sec' => $fadeOutSec,
            ],
            'ducking' => [
                'enabled' => $duckingEnabled,
                'target_music_db' => $duckTargetDb,
                'reduction_db' => $duckReductionDb,
                'attack_ms' => $attackMs,
                'release_ms' => $releaseMs,
            ],
        ];

        $check = $this->validateAudioPlan($plan);
        if (!$check['valid']) {
            throw new \InvalidArgumentException('Invalid audio post-production parameters: ' . implode(' ', $check['errors']));
        }

        return $plan;
    }

    /**
     * Validate audio gain, ducking, and fade parameters to prevent speech distortion.
     */
    public function validateAudioPlan(array $plan): array
    {
        $errors = [];

        $gain = (float) ($plan['dialogue']['gain_db'] ?? 0.0);
        if ($gain < -24.0 || $gain > 12.0) {
            $errors[] = 'dialogue.gain_db must be between -24 dB and +12 dB to prevent distortion.';
        }

        $musicVol = (float) ($plan['music']['volume_db'] ?? -16.0);
        if ($musicVol < -60.0 || $musicVol > 0.0) {
            $errors[] = 'music.volume_db must be between -60 dB and 0 dB.';
        }

        $fadeIn = (float) ($plan['music']['fade_in_sec'] ?? 0.0);
        $fadeOut = (float) ($plan['music']['fade_out_sec'] ?? 0.0);
        if ($fadeIn < 0.0 || $fadeOut < 0.0) {
            $errors[] = 'Audio fade durations must be >= 0.';
        }

        $duck = $plan['ducking'] ?? [];
        if (!empty($duck['enabled'])) {
            $red = (float) ($duck['reduction_db'] ?? 0.0);
            $att = (int) ($duck['attack_ms'] ?? 0);
            $rel = (int) ($duck['release_ms'] ?? 0);
            if ($red < 2.0 || $red > 30.0) {
                $errors[] = 'ducking.reduction_db must be between 2 dB and 30 dB.';
            }
            if ($att < 10 || $att > 2000 || $rel < 50 || $rel > 5000) {
                $errors[] = 'ducking attack_ms/release_ms out of safe bounds.';
            }
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * Update audio settings on timeline_state non-destructively and invalidate prior export approval.
     */
    public function updateAudioSettings(array $timelineState, array $overrides): array
    {
        $current = $timelineState['audio'] ?? [];
        $mergedOptions = [
            'dialogue_enhance' => $overrides['dialogue_enhance'] ?? ($current['dialogue']['enhance'] ?? true),
            'noise_reduction' => $overrides['noise_reduction'] ?? ($current['dialogue']['noise_reduction'] ?? true),
            'dialogue_norm_lufs' => $overrides['dialogue_norm_lufs'] ?? ($current['dialogue']['normalize_lufs'] ?? -16.0),
            'dialogue_gain_db' => $overrides['dialogue_gain_db'] ?? ($current['dialogue']['gain_db'] ?? 0.0),
            'music_mood' => $overrides['music_mood'] ?? ($current['music']['mood'] ?? 'subtle_ambient'),
            'music_media_id' => array_key_exists('music_media_id', $overrides) ? $overrides['music_media_id'] : ($current['music']['media_id'] ?? null),
            'music_volume_db' => $overrides['music_volume_db'] ?? ($current['music']['volume_db'] ?? -16.0),
            'fade_in_sec' => $overrides['fade_in_sec'] ?? ($current['music']['fade_in_sec'] ?? 1.0),
            'fade_out_sec' => $overrides['fade_out_sec'] ?? ($current['music']['fade_out_sec'] ?? 1.5),
            'ducking_enabled' => array_key_exists('ducking_enabled', $overrides) ? $overrides['ducking_enabled'] : ($current['ducking']['enabled'] ?? true),
            'duck_target_db' => $overrides['duck_target_db'] ?? ($current['ducking']['target_music_db'] ?? -22.0),
            'duck_reduction_db' => $overrides['duck_reduction_db'] ?? ($current['ducking']['reduction_db'] ?? 10.0),
            'attack_ms' => $overrides['attack_ms'] ?? ($current['ducking']['attack_ms'] ?? 120),
            'release_ms' => $overrides['release_ms'] ?? ($current['ducking']['release_ms'] ?? 450),
        ];

        $timelineState['audio'] = $this->buildAudioPlan($mergedOptions);
        if (isset($timelineState['reviewState'])) {
            $timelineState['reviewState']['status'] = 'pending_review';
            $timelineState['reviewState']['approved_at'] = null;
        }

        return $timelineState;
    }
}
