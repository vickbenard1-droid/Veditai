<?php

namespace App\Services;

use Symfony\Component\Process\Process;

class VideoProcessingService
{
    protected string $ffmpegBin;
    protected string $ffprobeBin;

    public function __construct()
    {
        $this->ffmpegBin = (string) env('FFMPEG_BIN', 'ffmpeg');
        $this->ffprobeBin = (string) env('FFPROBE_BIN', 'ffprobe');
    }

    public function isAvailable(): bool
    {
        try {
            $p = new Process([$this->ffmpegBin, '-version']);
            $p->setTimeout(5);
            $p->run();
            return $p->isSuccessful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Extract real stream metadata using ffprobe.
     */
    public function probe(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new \RuntimeException("Media file not found: {$filePath}");
        }

        $p = new Process([
            $this->ffprobeBin,
            '-v', 'quiet',
            '-print_format', 'json',
            '-show_format',
            '-show_streams',
            $filePath,
        ]);
        $p->setTimeout(30);
        $p->run();

        if (!$p->isSuccessful()) {
            throw new \RuntimeException('FFprobe failed: ' . trim($p->getErrorOutput()));
        }

        $json = json_decode($p->getOutput(), true);
        if (!is_array($json)) {
            throw new \RuntimeException('Invalid or corrupted media stream.');
        }

        $videoStream = null;
        $audioStream = null;
        foreach ($json['streams'] ?? [] as $stream) {
            if (($stream['codec_type'] ?? '') === 'video' && !$videoStream) {
                $videoStream = $stream;
            }
            if (($stream['codec_type'] ?? '') === 'audio' && !$audioStream) {
                $audioStream = $stream;
            }
        }

        $fps = 0.0;
        if (!empty($videoStream['r_frame_rate']) && str_contains($videoStream['r_frame_rate'], '/')) {
            [$num, $den] = explode('/', $videoStream['r_frame_rate'], 2);
            if ((float) $den > 0) {
                $fps = round((float) $num / (float) $den, 2);
            }
        }

        return [
            'duration' => round((float) ($json['format']['duration'] ?? 0), 3),
            'width' => (int) ($videoStream['width'] ?? 0),
            'height' => (int) ($videoStream['height'] ?? 0),
            'fps' => $fps,
            'video_codec' => $videoStream['codec_name'] ?? null,
            'audio_codec' => $audioStream['codec_name'] ?? null,
            'bitrate' => (int) ($json['format']['bit_rate'] ?? 0),
            'has_video' => $videoStream !== null,
            'has_audio' => $audioStream !== null,
        ];
    }

    /**
     * Detect silent intervals via FFmpeg silencedetect and compute speech keep-segments.
     */
    public function detectSilences(
        string $filePath,
        float $duration,
        float $thresholdDb = -35.0,
        float $minSilenceDuration = 0.6,
        float $padBefore = 0.12,
        float $padAfter = 0.15
    ): array {
        $p = new Process([
            $this->ffmpegBin,
            '-hide_banner',
            '-i', $filePath,
            '-af', "silencedetect=noise={$thresholdDb}dB:d={$minSilenceDuration}",
            '-f', 'null',
            '-',
        ]);
        $p->setTimeout(120);
        $p->run();

        $stderr = $p->getErrorOutput();
        $silences = [];
        $currentStart = null;

        foreach (preg_split('/\r?\n/', $stderr) as $line) {
            if (preg_match('/silence_start:\s*([0-9.]+)/', $line, $m)) {
                $currentStart = (float) $m[1];
            } elseif (preg_match('/silence_end:\s*([0-9.]+)\s*\|\s*silence_duration:\s*([0-9.]+)/', $line, $m)) {
                $end = (float) $m[1];
                $dur = (float) $m[2];
                $start = $currentStart ?? max(0.0, $end - $dur);
                $silences[] = [
                    'start' => round($start, 3),
                    'end' => round($end, 3),
                    'duration' => round($dur, 3),
                ];
                $currentStart = null;
            }
        }

        if ($currentStart !== null && $duration > $currentStart) {
            $silences[] = [
                'start' => round($currentStart, 3),
                'end' => round($duration, 3),
                'duration' => round($duration - $currentStart, 3),
            ];
        }

        // Compute speech segments (inverse of silences with natural padding)
        $speechSegments = [];
        $cursor = 0.0;
        foreach ($silences as $s) {
            $segEnd = min($duration, $s['start'] + $padAfter);
            if ($segEnd - $cursor > 0.15) {
                $speechSegments[] = [
                    'start' => round(max(0.0, $cursor), 3),
                    'end' => round($segEnd, 3),
                ];
            }
            $cursor = max(0.0, $s['end'] - $padBefore);
        }
        if ($duration - $cursor > 0.15) {
            $speechSegments[] = [
                'start' => round($cursor, 3),
                'end' => round($duration, 3),
            ];
        }

        // Merge any overlapping padded speech segments
        $merged = [];
        foreach ($speechSegments as $seg) {
            if (empty($merged)) {
                $merged[] = $seg;
                continue;
            }
            $lastIdx = count($merged) - 1;
            if ($seg['start'] <= $merged[$lastIdx]['end'] + 0.05) {
                $merged[$lastIdx]['end'] = max($merged[$lastIdx]['end'], $seg['end']);
            } else {
                $merged[] = $seg;
            }
        }

        return [
            'silences' => $silences,
            'speech_segments' => $merged,
        ];
    }

    /**
     * Detect scene shot boundaries and black frames.
     */
    public function detectScenesAndBlackFrames(string $filePath, float $sceneThreshold = 0.30): array
    {
        $p = new Process([
            $this->ffmpegBin,
            '-hide_banner',
            '-i', $filePath,
            '-vf', "blackdetect=d=0.4:pix_th=0.10,select='gt(scene,{$sceneThreshold})',showinfo",
            '-f', 'null',
            '-',
        ]);
        $p->setTimeout(120);
        $p->run();

        $stderr = $p->getErrorOutput();
        $scenes = [];
        $blackFrames = [];

        foreach (preg_split('/\r?\n/', $stderr) as $line) {
            if (preg_match('/pts_time:([0-9.]+)/', $line, $m)) {
                $scenes[] = round((float) $m[1], 3);
            }
            if (preg_match('/black_start:([0-9.]+)\s+black_end:([0-9.]+)\s+black_duration:([0-9.]+)/', $line, $m)) {
                $blackFrames[] = [
                    'start' => round((float) $m[1], 3),
                    'end' => round((float) $m[2], 3),
                    'duration' => round((float) $m[3], 3),
                ];
            }
        }

        return [
            'scenes' => array_values(array_unique($scenes)),
            'black_frames' => $blackFrames,
        ];
    }

    /**
     * Skin-tone-safe color grading presets.
     */
    public static function colorGradingPresets(): array
    {
        return [
            'natural' => ['label' => 'Natural', 'brightness' => 0.0, 'contrast' => 1.02, 'saturation' => 1.02, 'temperature' => 0.0, 'tint' => 0.0],
            'cinematic' => ['label' => 'Cinematic', 'brightness' => -0.02, 'contrast' => 1.12, 'saturation' => 0.94, 'temperature' => 0.04, 'tint' => -0.02],
            'warm' => ['label' => 'Warm', 'brightness' => 0.01, 'contrast' => 1.04, 'saturation' => 1.08, 'temperature' => 0.08, 'tint' => 0.01],
            'cool' => ['label' => 'Cool', 'brightness' => 0.0, 'contrast' => 1.06, 'saturation' => 0.96, 'temperature' => -0.08, 'tint' => 0.0],
            'vibrant' => ['label' => 'Vibrant', 'brightness' => 0.02, 'contrast' => 1.08, 'saturation' => 1.22, 'temperature' => 0.02, 'tint' => 0.0],
            'documentary' => ['label' => 'Documentary', 'brightness' => 0.0, 'contrast' => 1.06, 'saturation' => 0.92, 'temperature' => -0.02, 'tint' => 0.0],
            'commercial' => ['label' => 'Commercial', 'brightness' => 0.03, 'contrast' => 1.10, 'saturation' => 1.14, 'temperature' => 0.03, 'tint' => 0.0],
            'corporate' => ['label' => 'Professional Corporate', 'brightness' => 0.01, 'contrast' => 1.05, 'saturation' => 1.0, 'temperature' => -0.01, 'tint' => 0.0],
        ];
    }

    /**
     * Build FFmpeg color filter string from preset + manual overrides.
     */
    public function buildColorFilter(string $preset = 'natural', array $manual = []): string
    {
        $presets = self::colorGradingPresets();
        $base = $presets[$preset] ?? $presets['natural'];

        $brightness = max(-0.3, min(0.3, (float) ($manual['brightness'] ?? $base['brightness'])));
        $contrast = max(0.5, min(1.8, (float) ($manual['contrast'] ?? $base['contrast'])));
        $saturation = max(0.0, min(2.0, (float) ($manual['saturation'] ?? $base['saturation'])));
        $temp = max(-0.3, min(0.3, (float) ($manual['temperature'] ?? $base['temperature'])));
        $tint = max(-0.3, min(0.3, (float) ($manual['tint'] ?? $base['tint'])));

        $filters = [
            sprintf('eq=brightness=%.3f:contrast=%.3f:saturation=%.3f', $brightness, $contrast, $saturation),
        ];

        if (abs($temp) > 0.001 || abs($tint) > 0.001) {
            $filters[] = sprintf(
                'colorbalance=rs=%.3f:gs=%.3f:bs=%.3f:rm=%.3f:gm=%.3f:bm=%.3f',
                $temp * 0.5,
                $tint * 0.4,
                -$temp * 0.5,
                $temp * 0.6,
                $tint * 0.5,
                -$temp * 0.6
            );
        }

        return implode(',', $filters);
    }

    /**
     * Resolve target width/height from aspect ratio or explicit dimensions.
     */
    public static function resolveDimensions(string $aspectRatio = '16:9', ?int $width = null, ?int $height = null): array
    {
        if ($width && $height && $width >= 240 && $height >= 240) {
            return ['width' => $width - ($width % 2), 'height' => $height - ($height % 2)];
        }

        return match ($aspectRatio) {
            '9:16' => ['width' => 1080, 'height' => 1920],
            '1:1' => ['width' => 1080, 'height' => 1080],
            '4:5' => ['width' => 1080, 'height' => 1350],
            '4:3' => ['width' => 1440, 'height' => 1080],
            default => ['width' => 1920, 'height' => 1080],
        };
    }

    /**
     * Render final MP4 from one or more clips/segments with color grading,
     * aspect-ratio reframing, and optional xfade transitions.
     *
     * @param array $options [
     *   'segments' => [['path' => ..., 'start' => 0.0, 'end' => 5.0], ...],
     *   'output_path' => '/path/to/out.mp4',
     *   'aspect_ratio' => '16:9',
     *   'width' => null,
     *   'height' => null,
     *   'focus_x' => 0.5,
     *   'focus_y' => 0.5,
     *   'color_preset' => 'natural',
     *   'color_manual' => [],
     *   'transition' => 'cut', // cut|dissolve|fade|fadeblack|slideleft|slideright|zoomin
     *   'transition_duration' => 0.4,
     *   'fps' => 30,
     * ]
     */
    public function renderEdit(array $options): array
    {
        $segments = $options['segments'] ?? [];
        $outputPath = $options['output_path'] ?? '';
        if (empty($segments) || empty($outputPath)) {
            throw new \InvalidArgumentException('Segments and output_path are required for rendering.');
        }

        @mkdir(dirname($outputPath), 0775, true);

        $dims = self::resolveDimensions(
            $options['aspect_ratio'] ?? '16:9',
            $options['width'] ?? null,
            $options['height'] ?? null
        );
        $w = $dims['width'];
        $h = $dims['height'];
        $fps = (int) ($options['fps'] ?? 30);
        $focusX = max(0.0, min(1.0, (float) ($options['focus_x'] ?? 0.5)));
        $focusY = max(0.0, min(1.0, (float) ($options['focus_y'] ?? 0.5)));

        $colorFilter = $this->buildColorFilter(
            $options['color_preset'] ?? 'natural',
            $options['color_manual'] ?? []
        );

        // Intelligent cover-scale + focal-point crop (never stretches footage)
        $reframeFilter = sprintf(
            "scale=%d:%d:force_original_aspect_ratio=increase,crop=%d:%d:(iw-%d)*%.3f:(ih-%d)*%.3f,setsar=1,fps=%d",
            $w, $h, $w, $h, $w, $focusX, $h, $focusY, $fps
        );

        $args = [$this->ffmpegBin, '-y', '-hide_banner'];
        foreach ($segments as $seg) {
            if (isset($seg['start']) && (float) $seg['start'] > 0) {
                $args[] = '-ss';
                $args[] = (string) round((float) $seg['start'], 3);
            }
            if (isset($seg['end']) && (float) $seg['end'] > 0) {
                $dur = (float) $seg['end'] - (float) ($seg['start'] ?? 0);
                if ($dur > 0.05) {
                    $args[] = '-t';
                    $args[] = (string) round($dur, 3);
                }
            }
            $args[] = '-i';
            $args[] = $seg['path'];
        }

        $n = count($segments);
        $filterParts = [];
        for ($i = 0; $i < $n; $i++) {
            $filterParts[] = "[{$i}:v]{$reframeFilter},{$colorFilter},format=yuv420p[v{$i}]";
            $filterParts[] = "[{$i}:a]aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo[a{$i}]";
        }

        $transition = $options['transition'] ?? 'cut';
        $tDur = max(0.1, min(1.5, (float) ($options['transition_duration'] ?? 0.4)));

        if ($n === 1) {
            $finalV = '[v0]';
            $finalA = '[a0]';
        } elseif ($transition === 'cut') {
            $concatInputs = '';
            for ($i = 0; $i < $n; $i++) {
                $concatInputs .= "[v{$i}][a{$i}]";
            }
            $filterParts[] = "{$concatInputs}concat=n={$n}:v=1:a=1[vout][aout]";
            $finalV = '[vout]';
            $finalA = '[aout]';
        } else {
            $xfadeName = match ($transition) {
                'dissolve' => 'dissolve',
                'fadeblack' => 'fadeblack',
                'slideleft' => 'slideleft',
                'slideright' => 'slideright',
                'zoomin' => 'zoomin',
                default => 'fade',
            };

            $durations = [];
            foreach ($segments as $seg) {
                if (isset($seg['end']) && isset($seg['start'])) {
                    $durations[] = max(0.5, (float) $seg['end'] - (float) $seg['start']);
                } else {
                    $pInfo = $this->probe($seg['path']);
                    $durations[] = max(0.5, $pInfo['duration']);
                }
            }

            $prevV = '[v0]';
            $prevA = '[a0]';
            $accDur = $durations[0];

            for ($i = 1; $i < $n; $i++) {
                $offset = max(0.1, round($accDur - $tDur, 3));
                $outV = ($i === $n - 1) ? '[vout]' : "[vx{$i}]";
                $outA = ($i === $n - 1) ? '[aout]' : "[ax{$i}]";
                $filterParts[] = "{$prevV}[v{$i}]xfade=transition={$xfadeName}:duration={$tDur}:offset={$offset}{$outV}";
                $filterParts[] = "{$prevA}[a{$i}]acrossfade=d={$tDur}{$outA}";
                $prevV = $outV;
                $prevA = $outA;
                $accDur = $offset + $durations[$i];
            }
            $finalV = '[vout]';
            $finalA = '[aout]';
        }

        $args[] = '-filter_complex';
        $args[] = implode(';', $filterParts);
        $args[] = '-map';
        $args[] = $finalV;
        $args[] = '-map';
        $args[] = $finalA;
        $args[] = '-c:v';
        $args[] = 'libx264';
        $args[] = '-preset';
        $args[] = 'fast';
        $args[] = '-crf';
        $args[] = '22';
        $args[] = '-c:a';
        $args[] = 'aac';
        $args[] = '-b:a';
        $args[] = '192k';
        $args[] = '-movflags';
        $args[] = '+faststart';
        $args[] = $outputPath;

        $p = new Process($args);
        $p->setTimeout(300);
        $p->run();

        if (!$p->isSuccessful() || !is_file($outputPath)) {
            throw new \RuntimeException('FFmpeg render failed: ' . substr(trim($p->getErrorOutput()), -800));
        }

        $outMeta = $this->probe($outputPath);

        return [
            'output_path' => $outputPath,
            'file_size' => filesize($outputPath),
            'duration' => $outMeta['duration'],
            'width' => $outMeta['width'],
            'height' => $outMeta['height'],
        ];
    }
}
