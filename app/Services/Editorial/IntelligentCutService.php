<?php

namespace App\Services\Editorial;

class IntelligentCutService
{
    public const AUTO_ELIGIBLE = [
        'genuine_mistake',
        'false_start',
        'repeated_take',
        'dead_air',
    ];

    /**
     * Evaluate proposed cuts from a validated V2.1 Edit Plan.
     * - Automatically applies only high-confidence (>= 0.85) eligible cuts non-destructively.
     * - Preserves review-required (0.60..0.85) and protected-category footage intact.
     * - Produces reversible removedSegments[] and reviewCuts[] records.
     */
    public function evaluateAndApplyCuts(array $plan, ?int $editJobId = null): array
    {
        $projectId = (int) ($plan['project_id'] ?? 0);
        $clips = $plan['clips'] ?? [];
        $proposedCuts = $plan['proposed_cuts'] ?? [];

        $autoCutsByMedia = [];
        $removedSegments = [];
        $reviewCuts = [];

        foreach ($proposedCuts as $idx => $cut) {
            $cat = (string) ($cut['category'] ?? '');
            $conf = (float) ($cut['confidence'] ?? 0.0);
            $sourceIn = round((float) ($cut['source_in'] ?? 0.0), 3);
            $sourceOut = round((float) ($cut['source_out'] ?? 0.0), 3);
            $mediaId = (int) ($cut['media_id'] ?? 0);
            $cutId = (string) ($cut['cut_id'] ?? ('cut_' . ($idx + 1)));

            if ($mediaId <= 0 || $sourceOut <= $sourceIn) {
                continue;
            }

            $isProtected = in_array($cat, EditPlanValidator::PROTECTED_CATEGORIES, true);
            $isEligible = in_array($cat, self::AUTO_ELIGIBLE, true);
            $wantsAuto = (bool) ($cut['auto_apply'] ?? false);

            if ($wantsAuto && !$isProtected && $isEligible && $conf >= EditPlanValidator::AUTO_APPLY_CONFIDENCE_THRESHOLD) {
                $record = [
                    'cut_id' => $cutId,
                    'media_id' => $mediaId,
                    'source_in' => $sourceIn,
                    'source_out' => $sourceOut,
                    'duration' => round($sourceOut - $sourceIn, 3),
                    'category' => $cat,
                    'reason' => (string) ($cut['reason'] ?? 'High-confidence editorial cut'),
                    'evidence' => (string) ($cut['evidence'] ?? ''),
                    'confidence' => round($conf, 3),
                    'project_id' => $projectId,
                    'edit_job_id' => $editJobId,
                    'reversible' => true,
                    'restored' => false,
                ];
                $removedSegments[] = $record;
                $autoCutsByMedia[$mediaId][] = $record;
            } elseif (!$isProtected && $conf >= 0.60 && $conf < EditPlanValidator::AUTO_APPLY_CONFIDENCE_THRESHOLD) {
                $reviewCuts[] = [
                    'cut_id' => $cutId,
                    'media_id' => $mediaId,
                    'source_in' => $sourceIn,
                    'source_out' => $sourceOut,
                    'category' => $cat,
                    'reason' => (string) ($cut['reason'] ?? 'Review-recommended cut'),
                    'evidence' => (string) ($cut['evidence'] ?? ''),
                    'confidence' => round($conf, 3),
                    'auto_apply' => false,
                    'review_recommended' => true,
                    'reversible' => true,
                ];
            }
            // Protected categories & confidence < 0.60 are preserved untouched
        }

        // Non-destructively split clips around auto-applied cuts
        $resultingClips = [];
        foreach ($clips as $clip) {
            $mediaId = (int) $clip['media_id'];
            $cuts = $autoCutsByMedia[$mediaId] ?? [];
            if (empty($cuts)) {
                $resultingClips[] = $clip;
                continue;
            }

            usort($cuts, fn($a, $b) => $a['source_in'] <=> $b['source_in']);
            $segments = [[(float) $clip['source_in'], (float) $clip['source_out']]];

            foreach ($cuts as $c) {
                $nextSegments = [];
                foreach ($segments as [$segStart, $segEnd]) {
                    if ($c['source_out'] <= $segStart || $c['source_in'] >= $segEnd) {
                        $nextSegments[] = [$segStart, $segEnd];
                        continue;
                    }
                    if ($c['source_in'] > $segStart + 0.05) {
                        $nextSegments[] = [$segStart, $c['source_in']];
                    }
                    if ($c['source_out'] < $segEnd - 0.05) {
                        $nextSegments[] = [$c['source_out'], $segEnd];
                    }
                }
                $segments = $nextSegments;
            }

            foreach ($segments as $subIdx => [$sIn, $sOut]) {
                if (($sOut - $sIn) < 0.1) {
                    continue;
                }
                $sub = $clip;
                $sub['clip_id'] = ($clip['clip_id'] ?? 'c') . '_s' . ($subIdx + 1);
                $sub['source_in'] = round($sIn, 3);
                $sub['source_out'] = round($sOut, 3);
                $sub['reversible'] = true;
                $resultingClips[] = $sub;
            }
        }

        return [
            'clips' => $resultingClips,
            'removedSegments' => $removedSegments,
            'reviewCuts' => $reviewCuts,
        ];
    }

    /**
     * Restore a previously auto-removed segment into timeline_state without damaging surrounding clips.
     */
    public function restoreRemovedSegment(array $timelineState, string $cutId): array
    {
        $removed = $timelineState['removedSegments'] ?? [];
        $targetIndex = null;
        foreach ($removed as $idx => $seg) {
            if (($seg['cut_id'] ?? null) === $cutId && empty($seg['restored'])) {
                $targetIndex = $idx;
                break;
            }
        }

        if ($targetIndex === null) {
            throw new \InvalidArgumentException("Removed segment '{$cutId}' not found or already restored.");
        }

        $seg = $removed[$targetIndex];
        $clips = $timelineState['clips'] ?? [];

        $restoredClip = [
            'id' => 'restored_' . $cutId,
            'clip_id' => 'restored_' . $cutId,
            'mediaId' => (int) $seg['media_id'],
            'media_id' => (int) $seg['media_id'],
            'track' => 'video_main',
            'start' => round((float) $seg['source_in'], 3),
            'end' => round((float) $seg['source_out'], 3),
            'source_in' => round((float) $seg['source_in'], 3),
            'source_out' => round((float) $seg['source_out'], 3),
            'duration' => round((float) $seg['source_out'] - (float) $seg['source_in'], 3),
            'transition' => 'cut',
            'reversible' => true,
            'restored_from_cut_id' => $cutId,
        ];

        // Insert in source-chronological order among clips of the same media_id
        $inserted = false;
        $newClips = [];
        foreach ($clips as $clip) {
            $cMedia = (int) ($clip['mediaId'] ?? $clip['media_id'] ?? 0);
            $cStart = (float) ($clip['start'] ?? $clip['source_in'] ?? 0);
            if (!$inserted && $cMedia === (int) $seg['media_id'] && $cStart >= (float) $seg['source_out']) {
                $newClips[] = $restoredClip;
                $inserted = true;
            }
            $newClips[] = $clip;
        }
        if (!$inserted) {
            $newClips[] = $restoredClip;
        }

        // Recalculate sequential timeline_in / timeline_out
        $cursor = 0.0;
        foreach ($newClips as &$c) {
            $dur = round((float) ($c['duration'] ?? (($c['end'] ?? 0) - ($c['start'] ?? 0))), 3);
            $c['timeline_in'] = round($cursor, 3);
            $c['timeline_out'] = round($cursor + $dur, 3);
            $cursor += $dur;
        }
        unset($c);

        $removed[$targetIndex]['restored'] = true;
        $timelineState['clips'] = $newClips;
        $timelineState['removedSegments'] = $removed;

        return $timelineState;
    }
}
