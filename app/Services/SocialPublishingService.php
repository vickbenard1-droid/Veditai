<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class SocialPublishingService
{
    protected string $ffmpegBin;

    public function __construct(protected VideoProcessingService $videoService)
    {
        $this->ffmpegBin = (string) env('FFMPEG_BIN', 'ffmpeg');
    }

    /**
     * 8 platform-optimized export presets with current platform specifications.
     */
    public static function platformPresets(): array
    {
        return [
            'instagram_reels' => [
                'label' => 'Instagram Reels',
                'aspect_ratio' => '9:16',
                'width' => 1080,
                'height' => 1920,
                'fps' => 30,
                'video_codec' => 'libx264',
                'audio_codec' => 'aac',
                'video_bitrate' => '6000k',
                'audio_bitrate' => '192k',
                'max_duration_sec' => 90,
            ],
            'instagram_feed' => [
                'label' => 'Instagram Feed (Portrait 4:5)',
                'aspect_ratio' => '4:5',
                'width' => 1080,
                'height' => 1350,
                'fps' => 30,
                'video_codec' => 'libx264',
                'audio_codec' => 'aac',
                'video_bitrate' => '5000k',
                'audio_bitrate' => '192k',
                'max_duration_sec' => 60,
            ],
            'facebook_reels' => [
                'label' => 'Facebook Reels',
                'aspect_ratio' => '9:16',
                'width' => 1080,
                'height' => 1920,
                'fps' => 30,
                'video_codec' => 'libx264',
                'audio_codec' => 'aac',
                'video_bitrate' => '6000k',
                'audio_bitrate' => '192k',
                'max_duration_sec' => 90,
            ],
            'facebook_feed' => [
                'label' => 'Facebook Feed (Square 1:1)',
                'aspect_ratio' => '1:1',
                'width' => 1080,
                'height' => 1080,
                'fps' => 30,
                'video_codec' => 'libx264',
                'audio_codec' => 'aac',
                'video_bitrate' => '5000k',
                'audio_bitrate' => '192k',
                'max_duration_sec' => 240,
            ],
            'tiktok' => [
                'label' => 'TikTok',
                'aspect_ratio' => '9:16',
                'width' => 1080,
                'height' => 1920,
                'fps' => 30,
                'video_codec' => 'libx264',
                'audio_codec' => 'aac',
                'video_bitrate' => '6000k',
                'audio_bitrate' => '192k',
                'max_duration_sec' => 180,
            ],
            'youtube' => [
                'label' => 'YouTube (1080p Landscape)',
                'aspect_ratio' => '16:9',
                'width' => 1920,
                'height' => 1080,
                'fps' => 30,
                'video_codec' => 'libx264',
                'audio_codec' => 'aac',
                'video_bitrate' => '8000k',
                'audio_bitrate' => '192k',
                'max_duration_sec' => 3600,
            ],
            'youtube_shorts' => [
                'label' => 'YouTube Shorts',
                'aspect_ratio' => '9:16',
                'width' => 1080,
                'height' => 1920,
                'fps' => 30,
                'video_codec' => 'libx264',
                'audio_codec' => 'aac',
                'video_bitrate' => '6000k',
                'audio_bitrate' => '192k',
                'max_duration_sec' => 60,
            ],
            'linkedin' => [
                'label' => 'LinkedIn Video',
                'aspect_ratio' => '16:9',
                'width' => 1920,
                'height' => 1080,
                'fps' => 30,
                'video_codec' => 'libx264',
                'audio_codec' => 'aac',
                'video_bitrate' => '6000k',
                'audio_bitrate' => '192k',
                'max_duration_sec' => 600,
            ],
        ];
    }

    /**
     * Extract a crisp JPEG thumbnail frame from a video.
     */
    public function extractThumbnail(string $videoPath, string $outputJpgPath, float $atSeconds = 1.0): string
    {
        @mkdir(dirname($outputJpgPath), 0775, true);

        $p = new Process([
            $this->ffmpegBin, '-y', '-hide_banner', '-loglevel', 'error',
            '-ss', (string) max(0.0, round($atSeconds, 2)),
            '-i', $videoPath,
            '-vframes', '1',
            '-q:v', '2',
            $outputJpgPath,
        ]);
        $p->setTimeout(30);
        $p->run();

        if (!$p->isSuccessful() || !is_file($outputJpgPath)) {
            throw new \RuntimeException('Thumbnail extraction failed: ' . trim($p->getErrorOutput()));
        }

        return $outputJpgPath;
    }

    /**
     * Export video to a platform preset (or custom aspect ratio/dimensions) with focal-point reframing + thumbnail.
     */
    public function exportForPlatform(array $options): array
    {
        $presets = self::platformPresets();
        $presetKey = $options['preset'] ?? 'youtube';
        $cfg = $presets[$presetKey] ?? $presets['youtube'];

        $aspectRatio = $options['aspect_ratio'] ?? $cfg['aspect_ratio'];
        $width = isset($options['width']) ? (int) $options['width'] : $cfg['width'];
        $height = isset($options['height']) ? (int) $options['height'] : $cfg['height'];

        $res = $this->videoService->renderEdit([
            'segments' => [
                [
                    'path' => $options['video_path'],
                    'start' => $options['start'] ?? 0,
                    'end' => $options['end'] ?? null,
                ],
            ],
            'output_path' => $options['output_path'],
            'aspect_ratio' => $aspectRatio,
            'width' => $width,
            'height' => $height,
            'focus_x' => $options['focus_x'] ?? 0.5,
            'focus_y' => $options['focus_y'] ?? 0.5,
            'color_preset' => $options['color_preset'] ?? 'natural',
            'color_manual' => $options['color_manual'] ?? [],
            'fps' => $options['fps'] ?? $cfg['fps'],
        ]);

        if (!empty($options['thumbnail_path'])) {
            $thumbAt = min(1.0, max(0.0, ($res['duration'] ?? 1.0) * 0.25));
            $this->extractThumbnail($res['output_path'], $options['thumbnail_path'], $thumbAt);
            $res['thumbnail_path'] = $options['thumbnail_path'];
        }

        $res['preset'] = $presetKey;
        $res['aspect_ratio'] = $aspectRatio;

        return $res;
    }

    /**
     * Generate platform-specific titles, captions, descriptions, and hashtags.
     */
    public function generatePublishingPack(array $context): array
    {
        $platform = $context['platform'] ?? 'instagram_reels';
        $topic = trim((string) ($context['topic'] ?? $context['project_name'] ?? 'Vedit AI Video'));
        $transcript = trim((string) ($context['transcript'] ?? ''));

        $fallback = [
            'platform' => $platform,
            'title' => $topic,
            'caption' => "Watch: {$topic} — edited with Vedit AI.",
            'description' => $transcript !== '' ? substr($transcript, 0, 280) : "Produced and formatted for {$platform} using Vedit AI Video Studio.",
            'hashtags' => ['#VeditAI', '#VideoEditing', '#ContentCreator', '#' . str_replace('_', '', ucwords($platform, '_'))],
            'ai_generated' => false,
            'status_note' => 'Export materials prepared for download (direct publishing requires official platform OAuth integration).',
        ];

        $apiKey = SystemSetting::get('ai_api_key', config('vedit.ai_key'));
        $provider = SystemSetting::get('ai_provider', 'openai');
        $model = SystemSetting::get('ai_model', 'gpt-4o');

        if (empty($apiKey)) {
            return $fallback;
        }

        $sys = 'You are a social media growth strategist. Return ONLY valid JSON with keys: title (string), caption (string), description (string), hashtags (array of 5-8 hashtag strings starting with #).';
        $userMsg = "Platform: {$platform}\nTopic: {$topic}\nTranscript excerpt: " . substr($transcript, 0, 1200);

        try {
            if ($provider === 'anthropic') {
                $res = Http::withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ])->timeout(20)->post('https://api.anthropic.com/v1/messages', [
                    'model' => $model ?: 'claude-3-5-sonnet-20241022',
                    'max_tokens' => 400,
                    'system' => $sys,
                    'messages' => [['role' => 'user', 'content' => $userMsg]],
                ]);
                $raw = $res->ok() ? (string) data_get($res->json(), 'content.0.text', '') : '';
            } else {
                $openaiModel = (empty($model) || str_contains(strtolower($model), 'claude')) ? 'gpt-4o-mini' : $model;
                $res = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])->timeout(20)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $openaiModel,
                    'max_tokens' => 400,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $sys],
                        ['role' => 'user', 'content' => $userMsg],
                    ],
                ]);
                $raw = $res->ok() ? (string) data_get($res->json(), 'choices.0.message.content', '') : '';
            }

            $parsed = json_decode($raw, true);
            if (is_array($parsed) && !empty($parsed['title'])) {
                return array_merge($fallback, [
                    'title' => (string) $parsed['title'],
                    'caption' => (string) ($parsed['caption'] ?? $fallback['caption']),
                    'description' => (string) ($parsed['description'] ?? $fallback['description']),
                    'hashtags' => is_array($parsed['hashtags'] ?? null) ? $parsed['hashtags'] : $fallback['hashtags'],
                    'ai_generated' => true,
                ]);
            }
        } catch (\Throwable $e) {
            return $fallback;
        }

        return $fallback;
    }
}
