<?php

namespace App\Services\Editorial;

class EditPlanValidator
{
    public const SCHEMA_VERSION = '2.1';

    public const VALID_PROFILES = [
        'documentary',
        'interview',
        'educational',
        'corporate',
        'promotional',
        'event_coverage',
        'podcast',
        'social_media',
        'music_video',
    ];

    public const VALID_INTENSITIES = [
        'conservative',
        'balanced',
        'aggressive',
    ];

    public const PROTECTED_CATEGORIES = [
        'natural_breathing',
        'emotional_pause',
        'dramatic_silence',
        'meaningful_reaction',
    ];

    public const AUTO_CUT_ELIGIBLE_CATEGORIES = [
        'genuine_mistake',
        'false_start',
        'repeated_take',
        'filler_disfluency',
        'dead_air',
    ];

    public const AUTO_APPLY_CONFIDENCE_THRESHOLD = 0.85;

    /**
     * Validate a V2.1 Edit Plan JSON array.
     * Returns ['valid' => bool, 'errors' => string[]].
     */
    public function validate(array $plan): array
    {
        $errors = [];

        if (($plan['schema_version'] ?? null) !== self::SCHEMA_VERSION) {
            $errors[] = 'schema_version must be ' . self::SCHEMA_VERSION . '.';
        }
        if (empty($plan['project_id']) || !is_int($plan['project_id'])) {
            $errors[] = 'project_id must be a positive integer.';
        }
        if (!in_array($plan['profile'] ?? null, self::VALID_PROFILES, true)) {
            $errors[] = 'Invalid profile. Allowed: ' . implode(', ', self::VALID_PROFILES) . '.';
        }
        if (empty($plan['narrative_structure']) || !is_string($plan['narrative_structure'])) {
            $errors[] = 'narrative_structure is required.';
        }
        if (!in_array($plan['intensity'] ?? null, self::VALID_INTENSITIES, true)) {
            $errors[] = 'Invalid intensity. Allowed: conservative, balanced, aggressive.';
        }
        if (empty($plan['output']) || !is_array($plan['output']) || empty($plan['output']['aspect_ratio'])) {
            $errors[] = 'output.aspect_ratio is required.';
        }
        if (!isset($plan['sections']) || !is_array($plan['sections']) || empty($plan['sections'])) {
            $errors[] = 'sections must be a non-empty array.';
        }
        if (!isset($plan['clips']) || !is_array($plan['clips']) || empty($plan['clips'])) {
            $errors[] = 'clips must be a non-empty array.';
        } else {
            foreach ($plan['clips'] as $idx => $clip) {
                if (empty($clip['media_id']) || !isset($clip['source_in'], $clip['source_out'])) {
                    $errors[] = "clips[{$idx}] must include media_id, source_in, and source_out.";
                    continue;
                }
                if ((float) $clip['source_out'] <= (float) $clip['source_in']) {
                    $errors[] = "clips[{$idx}] source_out must be greater than source_in.";
                }
                if (($clip['reversible'] ?? false) !== true) {
                    $errors[] = "clips[{$idx}] must be reversible (non-destructive).";
                }
            }
        }

        if (isset($plan['proposed_cuts']) && is_array($plan['proposed_cuts'])) {
            foreach ($plan['proposed_cuts'] as $idx => $cut) {
                foreach (['media_id', 'source_in', 'source_out', 'category', 'reason', 'confidence', 'auto_apply', 'review_recommended', 'reversible'] as $req) {
                    if (!array_key_exists($req, $cut)) {
                        $errors[] = "proposed_cuts[{$idx}] is missing required field '{$req}'.";
                    }
                }
                if (isset($cut['source_in'], $cut['source_out']) && (float) $cut['source_out'] <= (float) $cut['source_in']) {
                    $errors[] = "proposed_cuts[{$idx}] source_out must be greater than source_in.";
                }
                $conf = (float) ($cut['confidence'] ?? 0);
                if ($conf < 0.0 || $conf > 1.0) {
                    $errors[] = "proposed_cuts[{$idx}] confidence must be between 0.0 and 1.0.";
                }
                if (($cut['reversible'] ?? false) !== true) {
                    $errors[] = "proposed_cuts[{$idx}] must be reversible.";
                }
                $cat = (string) ($cut['category'] ?? '');
                $autoApply = (bool) ($cut['auto_apply'] ?? false);

                // Safety rule: never auto-cut protected categories or low-confidence (< 0.85) decisions
                if ($autoApply && in_array($cat, self::PROTECTED_CATEGORIES, true)) {
                    $errors[] = "proposed_cuts[{$idx}] cannot auto_apply protected category '{$cat}'.";
                }
                if ($autoApply && $conf < self::AUTO_APPLY_CONFIDENCE_THRESHOLD) {
                    $errors[] = "proposed_cuts[{$idx}] cannot auto_apply with confidence {$conf} (< 0.85).";
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
}
