<?php

namespace App\Services\Editorial;

class GraphicsIntelligenceService
{
    public function catalogue(): array
    {
        return config('vedit_graphics_templates.templates', []);
    }

    public function safeZones(string $aspectRatio): array
    {
        $zones = config('vedit_graphics_templates.safe_zones', []);
        return $zones[$aspectRatio] ?? $zones['16:9'] ?? ['top' => 0.08, 'bottom' => 0.10, 'left' => 0.06, 'right' => 0.06];
    }

    /**
     * Recommend profile-appropriate, editable graphics for a V2.1 edit plan.
     */
    public function recommendForPlan(array $plan, array $options = []): array
    {
        $profile = (string) ($plan['profile'] ?? 'documentary');
        $aspectRatio = (string) ($plan['output']['aspect_ratio'] ?? '16:9');
        $title = (string) ($options['title'] ?? 'Vedit Studio Production');
        $templates = $this->catalogue();

        $profileMap = [
            'interview' => ['speaker_id', 'designation_badge'],
            'documentary' => ['section_heading', 'lower_third', 'callout'],
            'educational' => ['section_heading', 'callout', 'infographic'],
            'corporate' => ['opening_title', 'lower_third', 'closing_screen'],
            'promotional' => ['opening_title', 'callout', 'closing_screen'],
            'event_coverage' => ['opening_title', 'lower_third'],
            'podcast' => ['speaker_id', 'animated_caption'],
            'social_media' => ['animated_caption', 'callout'],
            'music_video' => ['opening_title', 'logo_animation'],
        ];

        $chosenTypes = $profileMap[$profile] ?? ['lower_third'];
        $recommended = [];
        $cursor = 0.8;

        foreach ($chosenTypes as $idx => $type) {
            if (!isset($templates[$type])) {
                continue;
            }
            $tpl = $templates[$type];
            if (!in_array($aspectRatio, $tpl['aspect_ratios'] ?? [], true)) {
                continue;
            }

            $item = [
                'graphic_id' => 'g_' . ($idx + 1),
                'template_key' => $type,
                'template_id' => $tpl['id'],
                'type' => $type,
                'track' => 'graphics_1',
                'timeline_in' => round($cursor, 3),
                'duration' => (float) $tpl['default_duration_sec'],
                'timeline_out' => round($cursor + (float) $tpl['default_duration_sec'], 3),
                'aspect_ratio' => $aspectRatio,
                'safe_zone' => $this->safeZones($aspectRatio),
                'editable' => true,
                'props' => [
                    'title' => $title,
                    'subtitle' => ucfirst(str_replace('_', ' ', $profile)),
                    'font_family' => $tpl['font_family'],
                    'font_weight' => $tpl['font_weight'],
                    'text_color' => $tpl['text_color'],
                    'background_color' => $tpl['background_color'],
                    'position' => $tpl['position'],
                    'alignment' => $tpl['alignment'],
                    'animation_type' => $tpl['animation_type'],
                    'animation_duration_sec' => $tpl['animation_duration_sec'],
                ],
            ];

            $validation = $this->validateGraphic($item, $aspectRatio);
            if ($validation['valid']) {
                $recommended[] = $item;
                $cursor += (float) $tpl['default_duration_sec'] + 1.5;
            }
        }

        return $recommended;
    }

    /**
     * Validate a single graphic element against template constraints & aspect-ratio compatibility.
     */
    public function validateGraphic(array $graphic, string $aspectRatio = '16:9'): array
    {
        $errors = [];
        $templates = $this->catalogue();
        $type = (string) ($graphic['type'] ?? $graphic['template_key'] ?? '');

        if ($type === '' || !isset($templates[$type])) {
            $errors[] = "Unknown graphics template '{$type}'.";
            return ['valid' => false, 'errors' => $errors];
        }

        $tpl = $templates[$type];
        if (!in_array($aspectRatio, $tpl['aspect_ratios'] ?? [], true)) {
            $errors[] = "Template '{$type}' is not compatible with aspect ratio '{$aspectRatio}'.";
        }

        $tlIn = (float) ($graphic['timeline_in'] ?? -1);
        $dur = (float) ($graphic['duration'] ?? 0);
        if ($tlIn < 0) {
            $errors[] = 'timeline_in must be >= 0.';
        }
        if ($dur < (float) $tpl['min_duration_sec'] || $dur > (float) $tpl['max_duration_sec']) {
            $errors[] = "duration ({$dur}s) must be between {$tpl['min_duration_sec']}s and {$tpl['max_duration_sec']}s for '{$type}'.";
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * Edit an existing graphic on timeline_state and invalidate any prior final-export approval.
     */
    public function updateGraphicInTimeline(array $timelineState, string $graphicId, array $updates): array
    {
        $graphics = $timelineState['graphics'] ?? [];
        $aspectRatio = (string) ($timelineState['aspect_ratio'] ?? '16:9');
        $found = false;

        foreach ($graphics as &$g) {
            if (($g['graphic_id'] ?? null) === $graphicId) {
                $candidate = array_merge($g, $updates);
                if (isset($updates['props']) && is_array($updates['props'])) {
                    $candidate['props'] = array_merge($g['props'] ?? [], $updates['props']);
                }
                if (isset($candidate['timeline_in'], $candidate['duration'])) {
                    $candidate['timeline_out'] = round((float) $candidate['timeline_in'] + (float) $candidate['duration'], 3);
                }
                $check = $this->validateGraphic($candidate, $aspectRatio);
                if (!$check['valid']) {
                    throw new \InvalidArgumentException(implode(' ', $check['errors']));
                }
                $g = $candidate;
                $found = true;
                break;
            }
        }
        unset($g);

        if (!$found) {
            throw new \InvalidArgumentException("Graphic '{$graphicId}' not found on timeline.");
        }

        $timelineState['graphics'] = $graphics;
        if (isset($timelineState['reviewState'])) {
            $timelineState['reviewState']['status'] = 'pending_review';
            $timelineState['reviewState']['approved_at'] = null;
        }

        return $timelineState;
    }
}
