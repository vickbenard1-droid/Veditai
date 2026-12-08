<?php

namespace App\Services\Editorial;

use App\Models\MediaFile;
use App\Models\VideoAnalysis;
use Illuminate\Support\Collection;

class FootageIntelligenceService
{
    /**
     * Analyse the entire collection of uploaded media for a project and build a unified,
     * searchable footage_index without modifying or deleting any original media files.
     *
     * @param  Collection<int, MediaFile>|array<int, MediaFile>  $mediaFiles
     */
    public function analyzeProjectFootage(int $projectId, iterable $mediaFiles): array
    {
        $collection = $mediaFiles instanceof Collection ? $mediaFiles : collect($mediaFiles);
        $mediaIds = $collection->pluck('id')->filter()->all();

        $analyses = VideoAnalysis::whereIn('media_file_id', $mediaIds)
            ->get()
            ->keyBy('media_file_id');

        $clips = [];
        $aRollIds = [];
        $bRollIds = [];
        $totalDuration = 0.0;

        foreach ($collection as $media) {
            /** @var MediaFile $media */
            $analysis = $analyses->get($media->id);
            $duration = (float) ($analysis?->duration ?: $media->duration ?: 0.0);
            $totalDuration += $duration;

            $scenes = is_array($analysis?->scenes_json) ? $analysis->scenes_json : [];
            $silences = is_array($analysis?->silences_json) ? $analysis->silences_json : [];
            $speechSegments = is_array($analysis?->speech_segments_json) ? $analysis->speech_segments_json : [];
            $blackFrames = is_array($analysis?->black_frames_json) ? $analysis->black_frames_json : [];

            $hasDialogue = !empty($speechSegments) || str_contains(strtolower((string) $media->name), 'interview')
                || str_contains(strtolower((string) $media->name), 'talk')
                || str_contains(strtolower((string) $media->name), 'take');

            $isBroll = !$hasDialogue && (
                str_contains(strtolower((string) $media->name), 'broll')
                || str_contains(strtolower((string) $media->name), 'b-roll')
                || str_contains(strtolower((string) $media->name), 'cutaway')
                || ($analysis !== null && empty($speechSegments) && $duration > 0)
            );

            $role = $isBroll ? 'b_roll' : 'a_roll';
            if ($role === 'b_roll') {
                $bRollIds[] = $media->id;
            } else {
                $aRollIds[] = $media->id;
            }

            $cutCandidates = $this->detectCutCandidates($media->id, $silences, $speechSegments, $duration);

            $clips[] = [
                'media_id' => $media->id,
                'name' => $media->name,
                'role' => $role,
                'duration' => round($duration, 3),
                'technical' => [
                    'width' => $analysis?->width ?? null,
                    'height' => $analysis?->height ?? null,
                    'fps' => $analysis?->fps ?? null,
                    'video_codec' => $analysis?->video_codec ?? null,
                    'audio_codec' => $analysis?->audio_codec ?? null,
                    'mime_type' => $media->mime_type,
                    'file_size' => (int) ($media->file_size ?? $media->size_bytes ?? 0),
                ],
                'scenes' => $scenes,
                'silences' => $silences,
                'speech_segments' => $speechSegments,
                'black_frames' => $blackFrames,
                'cut_candidates' => $cutCandidates,
            ];
        }

        $takeGroups = $this->detectRepeatedTakeGroups($clips);

        return [
            'project_id' => $projectId,
            'analyzed_at' => now('UTC')->toIso8601String(),
            'clip_count' => count($clips),
            'total_source_duration_sec' => round($totalDuration, 3),
            'relationships' => [
                'a_roll_media_ids' => $aRollIds,
                'b_roll_media_ids' => $bRollIds,
                'repeated_take_groups' => $takeGroups,
            ],
            'clips' => $clips,
        ];
    }

    /**
     * Identify silence, false-start, and pause candidates with confidence & evidence.
     */
    protected function detectCutCandidates(int $mediaId, array $silences, array $speechSegments, float $duration): array
    {
        $candidates = [];

        foreach ($silences as $idx => $sil) {
            $start = round((float) ($sil['start'] ?? 0), 3);
            $end = round((float) ($sil['end'] ?? 0), 3);
            $len = round($end - $start, 3);
            if ($len < 0.3) {
                continue;
            }

            if ($len >= 1.8) {
                $category = 'dead_air';
                $confidence = 0.92;
                $reason = "Extended {$len}s dead-air silence with no dialogue.";
            } elseif ($len >= 0.8) {
                $category = 'emotional_pause';
                $confidence = 0.65;
                $reason = "Mid-length {$len}s pause; may be intentional dramatic or emotional pause.";
            } else {
                $category = 'natural_breathing';
                $confidence = 0.45;
                $reason = "Brief {$len}s natural breathing pause between phrases.";
            }

            $candidates[] = [
                'cut_id' => "cand_{$mediaId}_{$idx}",
                'media_id' => $mediaId,
                'source_in' => $start,
                'source_out' => min($end, $duration > 0 ? $duration : $end),
                'category' => $category,
                'reason' => $reason,
                'evidence' => "Acoustic silence detected ({$start}s–{$end}s, {$len}s duration)",
                'confidence' => $confidence,
                'reversible' => true,
            ];
        }

        // Detect very short isolated opening speech burst followed by silence (likely false start)
        if (count($speechSegments) >= 2) {
            $first = $speechSegments[0];
            $firstLen = (float) ($first['end'] ?? 0) - (float) ($first['start'] ?? 0);
            $gap = (float) ($speechSegments[1]['start'] ?? 0) - (float) ($first['end'] ?? 0);
            if ($firstLen > 0.1 && $firstLen <= 1.5 && $gap >= 1.2) {
                $candidates[] = [
                    'cut_id' => "cand_{$mediaId}_false_start",
                    'media_id' => $mediaId,
                    'source_in' => round((float) $first['start'], 3),
                    'source_out' => round((float) $speechSegments[1]['start'], 3),
                    'category' => 'false_start',
                    'reason' => 'Short opening utterance followed by long hesitation before main take.',
                    'evidence' => sprintf('Speech burst %.2fs followed by %.2fs gap', $firstLen, $gap),
                    'confidence' => 0.88,
                    'reversible' => true,
                ];
            }
        }

        return $candidates;
    }

    /**
     * Group clips that share a normalized base stem (e.g. intro_take1.mp4, intro_take2.mp4).
     */
    protected function detectRepeatedTakeGroups(array $clips): array
    {
        $groups = [];
        foreach ($clips as $clip) {
            $base = strtolower(pathinfo((string) $clip['name'], PATHINFO_FILENAME));
            $stem = preg_replace('/[_\-\s]*(take|v|ver|clip)?[_\-\s]*\d+$/i', '', $base);
            $stem = trim((string) $stem);
            if ($stem === '') {
                continue;
            }
            $groups[$stem][] = $clip['media_id'];
        }

        $repeated = [];
        foreach ($groups as $stem => $ids) {
            if (count($ids) >= 2) {
                $repeated[] = [
                    'stem' => $stem,
                    'media_ids' => array_values($ids),
                ];
            }
        }

        return $repeated;
    }
}
