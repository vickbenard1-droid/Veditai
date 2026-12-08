<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;

class AiEditPlanService
{
    public static function editingStyles(): array
    {
        return [
            'corporate' => [
                'label' => 'Professional Corporate',
                'color_preset' => 'corporate',
                'transition' => 'dissolve',
                'transition_duration' => 0.4,
                'remove_silence' => true,
                'silence_threshold_db' => -35,
                'min_silence_duration' => 0.65,
                'pacing' => 'measured',
            ],
            'cinematic' => [
                'label' => 'Cinematic',
                'color_preset' => 'cinematic',
                'transition' => 'fadeblack',
                'transition_duration' => 0.6,
                'remove_silence' => false,
                'silence_threshold_db' => -40,
                'min_silence_duration' => 1.2,
                'pacing' => 'slow',
            ],
            'documentary' => [
                'label' => 'Documentary',
                'color_preset' => 'documentary',
                'transition' => 'dissolve',
                'transition_duration' => 0.5,
                'remove_silence' => true,
                'silence_threshold_db' => -38,
                'min_silence_duration' => 0.85,
                'pacing' => 'narrative',
            ],
            'social_media' => [
                'label' => 'Social Media (Reels / TikTok / Shorts)',
                'color_preset' => 'vibrant',
                'transition' => 'cut',
                'transition_duration' => 0.25,
                'remove_silence' => true,
                'silence_threshold_db' => -32,
                'min_silence_duration' => 0.4,
                'pacing' => 'fast',
            ],
            'educational' => [
                'label' => 'Educational / Tutorial',
                'color_preset' => 'natural',
                'transition' => 'dissolve',
                'transition_duration' => 0.35,
                'remove_silence' => true,
                'silence_threshold_db' => -35,
                'min_silence_duration' => 0.55,
                'pacing' => 'clear',
            ],
            'promotional' => [
                'label' => 'Promotional Advertisement',
                'color_preset' => 'commercial',
                'transition' => 'slideleft',
                'transition_duration' => 0.35,
                'remove_silence' => true,
                'silence_threshold_db' => -32,
                'min_silence_duration' => 0.4,
                'pacing' => 'energetic',
            ],
            'vlog' => [
                'label' => 'Vlog',
                'color_preset' => 'warm',
                'transition' => 'cut',
                'transition_duration' => 0.25,
                'remove_silence' => true,
                'silence_threshold_db' => -34,
                'min_silence_duration' => 0.5,
                'pacing' => 'conversational',
            ],
            'interview' => [
                'label' => 'Interview / Podcast',
                'color_preset' => 'natural',
                'transition' => 'dissolve',
                'transition_duration' => 0.3,
                'remove_silence' => true,
                'silence_threshold_db' => -36,
                'min_silence_duration' => 0.75,
                'pacing' => 'natural',
            ],
            'event_highlights' => [
                'label' => 'Event Highlights',
                'color_preset' => 'vibrant',
                'transition' => 'zoomin',
                'transition_duration' => 0.4,
                'remove_silence' => true,
                'silence_threshold_db' => -34,
                'min_silence_duration' => 0.5,
                'pacing' => 'dynamic',
            ],
            'customize' => [
                'label' => 'Customize',
                'color_preset' => 'natural',
                'transition' => 'dissolve',
                'transition_duration' => 0.3,
                'remove_silence' => true,
                'silence_threshold_db' => -35,
                'min_silence_duration' => 0.55,
                'pacing' => 'balanced',
            ],
            'montage' => [
                'label' => 'Montage',
                'color_preset' => 'vibrant',
                'transition' => 'zoomin',
                'transition_duration' => 0.3,
                'remove_silence' => true,
                'silence_threshold_db' => -32,
                'min_silence_duration' => 0.35,
                'pacing' => 'fast',
            ],
            'talking_head' => [
                'label' => 'Talking Head',
                'color_preset' => 'natural',
                'transition' => 'cut',
                'transition_duration' => 0.2,
                'remove_silence' => true,
                'silence_threshold_db' => -36,
                'min_silence_duration' => 0.45,
                'pacing' => 'conversational',
            ],
        ];
    }

    /**
     * Backward-compatible aliases mapping mobile style keys to canonical style definitions.
     */
    public static function styleAliases(): array
    {
        return [
            'reel' => 'social_media',
            'tutorial' => 'educational',
        ];
    }

    /**
     * Resolve a requested style key (including mobile aliases) to a canonical style key.
     */
    public static function resolveStyleKey(?string $style): string
    {
        $key = strtolower(trim((string) ($style ?? 'social_media')));
        $aliases = self::styleAliases();
        if (isset($aliases[$key])) {
            $key = $aliases[$key];
        }
        $styles = self::editingStyles();
        return isset($styles[$key]) ? $key : 'social_media';
    }

    /**
     * Generate a structured JSON edit plan from clips, analysis metadata, editing style, and prompt.
     */
    public function generatePlan(array $clipsWithAnalysis, array $options): array
    {
        $styles = self::editingStyles();
        $styleKey = self::resolveStyleKey($options['style'] ?? 'social_media');
        $styleCfg = $styles[$styleKey];

        $removeSilence = array_key_exists('remove_silence', $options)
            ? (bool) $options['remove_silence']
            : $styleCfg['remove_silence'];

        $targetDuration = isset($options['target_duration']) ? (float) $options['target_duration'] : null;
        $aspectRatio = $options['aspect_ratio'] ?? '16:9';
        $prompt = trim((string) ($options['prompt'] ?? ''));

        // Build deterministic baseline segments from real FFmpeg analysis
        $baselineSegments = [];
        $acc = 0.0;
        foreach ($clipsWithAnalysis as $clip) {
            $speechSegs = $clip['speech_segments'] ?? [];
            $duration = (float) ($clip['duration'] ?? 0);

            if ($removeSilence && !empty($speechSegs)) {
                foreach ($speechSegs as $seg) {
                    $segLen = (float) $seg['end'] - (float) $seg['start'];
                    if ($segLen < 0.2) {
                        continue;
                    }
                    if ($targetDuration && $acc + $segLen > $targetDuration) {
                        $remaining = $targetDuration - $acc;
                        if ($remaining >= 0.5) {
                            $baselineSegments[] = [
                                'media_id' => $clip['media_id'],
                                'start' => round((float) $seg['start'], 3),
                                'end' => round((float) $seg['start'] + $remaining, 3),
                                'reason' => 'Trimmed to fit target duration',
                            ];
                            $acc += $remaining;
                        }
                        break 2;
                    }
                    $baselineSegments[] = [
                        'media_id' => $clip['media_id'],
                        'start' => round((float) $seg['start'], 3),
                        'end' => round((float) $seg['end'], 3),
                        'reason' => 'Speech segment preserved (silence removed)',
                    ];
                    $acc += $segLen;
                }
            } elseif ($duration > 0) {
                $end = $targetDuration ? min($duration, max(0.5, $targetDuration - $acc)) : $duration;
                $baselineSegments[] = [
                    'media_id' => $clip['media_id'],
                    'start' => 0.0,
                    'end' => round($end, 3),
                    'reason' => 'Full clip retained',
                ];
                $acc += $end;
                if ($targetDuration && $acc >= $targetDuration) {
                    break;
                }
            }
        }

        $plan = [
            'style' => $styleKey,
            'style_label' => $styleCfg['label'],
            'aspect_ratio' => $aspectRatio,
            'color_preset' => $options['color_preset'] ?? $styleCfg['color_preset'],
            'transition' => $options['transition'] ?? $styleCfg['transition'],
            'transition_duration' => (float) ($options['transition_duration'] ?? $styleCfg['transition_duration']),
            'remove_silence' => $removeSilence,
            'estimated_duration' => round($acc, 2),
            'segments' => $baselineSegments,
            'notes' => 'Generated from real FFmpeg silence and scene analysis.',
            'ai_enhanced' => false,
        ];

        // If user provided custom instructions and AI provider is configured, enrich via GPT-4o / Anthropic
        $apiKey = SystemSetting::get('ai_api_key', config('vedit.ai_key'));
        $provider = SystemSetting::get('ai_provider', 'openai');
        $model = SystemSetting::get('ai_model', 'gpt-4o');

        if (!empty($apiKey) && !empty($prompt)) {
            $aiSuggestion = $this->requestAiRefinement($provider, $apiKey, $model, $plan, $prompt);
            if (is_array($aiSuggestion)) {
                if (!empty($aiSuggestion['color_preset']) && array_key_exists($aiSuggestion['color_preset'], VideoProcessingService::colorGradingPresets())) {
                    $plan['color_preset'] = $aiSuggestion['color_preset'];
                }
                if (!empty($aiSuggestion['transition']) && in_array($aiSuggestion['transition'], ['cut', 'dissolve', 'fade', 'fadeblack', 'slideleft', 'slideright', 'zoomin'], true)) {
                    $plan['transition'] = $aiSuggestion['transition'];
                }
                if (!empty($aiSuggestion['notes'])) {
                    $plan['notes'] = (string) $aiSuggestion['notes'];
                }
                $plan['ai_enhanced'] = true;
            }
        }

        return $plan;
    }

    protected function requestAiRefinement(string $provider, string $apiKey, string $model, array $baselinePlan, string $userPrompt): ?array
    {
        $sys = 'You are Vedit AI Video Director. Given a baseline edit plan and user instructions, return ONLY valid JSON with optional keys: color_preset (natural|cinematic|warm|cool|vibrant|documentary|commercial|corporate), transition (cut|dissolve|fade|fadeblack|slideleft|slideright|zoomin), notes (short 1-sentence director rationale).';
        $userMsg = 'User instruction: ' . $userPrompt . "\nBaseline plan: " . json_encode([
            'style' => $baselinePlan['style'],
            'aspect_ratio' => $baselinePlan['aspect_ratio'],
            'segment_count' => count($baselinePlan['segments']),
            'estimated_duration' => $baselinePlan['estimated_duration'],
        ]);

        try {
            if ($provider === 'anthropic') {
                $res = Http::withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ])->timeout(20)->post('https://api.anthropic.com/v1/messages', [
                    'model' => $model ?: 'claude-3-5-sonnet-20241022',
                    'max_tokens' => 300,
                    'system' => $sys,
                    'messages' => [['role' => 'user', 'content' => $userMsg]],
                ]);
                if ($res->ok()) {
                    $text = (string) data_get($res->json(), 'content.0.text', '');
                    return $this->extractJson($text);
                }
            } else {
                $openaiModel = (empty($model) || str_contains(strtolower($model), 'claude')) ? 'gpt-4o-mini' : $model;
                $res = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])->timeout(20)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $openaiModel,
                    'max_tokens' => 300,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $sys],
                        ['role' => 'user', 'content' => $userMsg],
                    ],
                ]);
                if ($res->ok()) {
                    $text = (string) data_get($res->json(), 'choices.0.message.content', '');
                    return $this->extractJson($text);
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    protected function extractJson(string $text): ?array
    {
        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return null;
    }
}
