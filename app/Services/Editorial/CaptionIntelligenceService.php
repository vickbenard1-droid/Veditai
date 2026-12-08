<?php

namespace App\Services\Editorial;

class CaptionIntelligenceService
{
    public const LOW_CONFIDENCE_THRESHOLD = 0.75;
    public const MAX_CHARS_PER_SECOND = 20.0;

    public static function captionStyles(): array
    {
        return [
            'clean_professional' => [
                'label' => 'Clean Professional',
                'font_family' => 'Plus Jakarta Sans',
                'font_weight' => 600,
                'text_color' => '#FFFFFF',
                'background_color' => 'rgba(15,23,42,0.78)',
                'highlight_color' => '#A855F7',
                'max_chars_per_line' => 42,
                'animation' => 'fade',
            ],
            'cinematic' => [
                'label' => 'Cinematic',
                'font_family' => 'Plus Jakarta Sans',
                'font_weight' => 500,
                'text_color' => '#F8FAFC',
                'background_color' => 'transparent',
                'highlight_color' => '#E2E8F0',
                'max_chars_per_line' => 46,
                'animation' => 'fade',
            ],
            'social_media_bold' => [
                'label' => 'Social Media Bold',
                'font_family' => 'Plus Jakarta Sans',
                'font_weight' => 800,
                'text_color' => '#FFFFFF',
                'background_color' => 'rgba(0,0,0,0.65)',
                'highlight_color' => '#FACC15',
                'max_chars_per_line' => 24,
                'animation' => 'pop',
            ],
            'minimal' => [
                'label' => 'Minimal',
                'font_family' => 'Plus Jakarta Sans',
                'font_weight' => 500,
                'text_color' => '#E5E7EB',
                'background_color' => 'rgba(0,0,0,0.40)',
                'highlight_color' => '#FFFFFF',
                'max_chars_per_line' => 40,
                'animation' => 'none',
            ],
            'documentary' => [
                'label' => 'Documentary',
                'font_family' => 'Plus Jakarta Sans',
                'font_weight' => 600,
                'text_color' => '#F3F4F6',
                'background_color' => 'rgba(9,9,16,0.72)',
                'highlight_color' => '#38BDF8',
                'max_chars_per_line' => 44,
                'animation' => 'fade',
            ],
            'karaoke_highlight' => [
                'label' => 'Karaoke Word Highlight',
                'font_family' => 'Plus Jakarta Sans',
                'font_weight' => 800,
                'text_color' => '#FFFFFF',
                'background_color' => 'rgba(17,17,28,0.75)',
                'highlight_color' => '#A855F7',
                'max_chars_per_line' => 26,
                'animation' => 'word_highlight',
            ],
        ];
    }

    /**
     * Build editable, safe-zone-aware captions from existing Whisper/transcript segments
     * while preserving original_text and flagging low-confidence segments for human review.
     */
    public function buildCaptionsFromTranscript(array $transcriptSegments, array $options = []): array
    {
        $styles = self::captionStyles();
        $styleKey = isset($styles[$options['style'] ?? '']) ? $options['style'] : 'clean_professional';
        $styleCfg = $styles[$styleKey];
        $aspectRatio = (string) ($options['aspect_ratio'] ?? '16:9');
        $safeZones = config('vedit_graphics_templates.safe_zones', []);
        $safeZone = $safeZones[$aspectRatio] ?? ['top' => 0.08, 'bottom' => 0.10, 'left' => 0.06, 'right' => 0.06];

        $captions = [];
        foreach ($transcriptSegments as $idx => $seg) {
            $start = round((float) ($seg['start'] ?? 0.0), 3);
            $end = round((float) ($seg['end'] ?? 0.0), 3);
            $original = trim((string) ($seg['text'] ?? ''));

            if ($original === '' || $end <= $start) {
                continue;
            }

            // Preserve original transcript verbatim; apply only light punctuation/capitalization polish
            $polished = ucfirst($original);
            if (!preg_match('/[.!?]$/', $polished)) {
                $polished .= '.';
            }

            $duration = max(0.2, round($end - $start, 3));
            $cps = round(mb_strlen($polished) / $duration, 2);
            $confidence = isset($seg['confidence']) ? (float) $seg['confidence'] : 0.95;
            $lowConfidence = $confidence < self::LOW_CONFIDENCE_THRESHOLD;
            $readingSpeedWarning = $cps > self::MAX_CHARS_PER_SECOND;

            $captions[] = [
                'caption_id' => 'cap_' . ($idx + 1),
                'start' => $start,
                'end' => $end,
                'duration' => $duration,
                'original_text' => $original,
                'text' => $polished,
                'speaker' => $seg['speaker'] ?? null,
                'confidence' => round($confidence, 3),
                'review_required' => $lowConfidence || $readingSpeedWarning,
                'review_reason' => $lowConfidence
                    ? 'Low transcription confidence; verify wording.'
                    : ($readingSpeedWarning ? "Reading speed {$cps} CPS exceeds 20 CPS." : null),
                'cps' => $cps,
                'editable' => true,
            ];
        }

        return [
            'style' => $styleKey,
            'style_config' => $styleCfg,
            'aspect_ratio' => $aspectRatio,
            'safe_zone' => $safeZone,
            'segments' => $captions,
        ];
    }

    /**
     * Change caption style on timeline_state and invalidate prior export approval.
     */
    public function updateCaptionStyle(array $timelineState, string $styleKey): array
    {
        $styles = self::captionStyles();
        if (!isset($styles[$styleKey])) {
            throw new \InvalidArgumentException("Unsupported caption style '{$styleKey}'.");
        }

        $timelineState['captions_meta'] = array_merge($timelineState['captions_meta'] ?? [], [
            'style' => $styleKey,
            'style_config' => $styles[$styleKey],
        ]);

        if (isset($timelineState['reviewState'])) {
            $timelineState['reviewState']['status'] = 'pending_review';
            $timelineState['reviewState']['approved_at'] = null;
        }

        return $timelineState;
    }
}
