<?php

namespace App\Services\Worker;

use App\Services\Editorial\QualityControlService;

class RenderJobValidator
{
    public const ALLOWED_VIDEO_CODECS = ['libx264', 'h264'];
    public const ALLOWED_AUDIO_CODECS = ['aac'];
    public const ALLOWED_FORMATS = ['mp4'];
    public const ALLOWED_RESOLUTIONS = ['1920x1080', '1080x1920', '1080x1080', '1080x1350', '1280x720', '3840x2160'];

    /**
     * Validate render configuration against strict allowlists (prevents arbitrary FFmpeg command injection).
     */
    public function validateRenderConfig(array $config): array
    {
        $errors = [];

        $vCodec = strtolower((string) ($config['video_codec'] ?? 'libx264'));
        $aCodec = strtolower((string) ($config['audio_codec'] ?? 'aac'));
        $format = strtolower((string) ($config['format'] ?? 'mp4'));
        $res = (string) ($config['resolution'] ?? '1920x1080');
        $fps = (int) ($config['fps'] ?? 30);

        if (!in_array($vCodec, self::ALLOWED_VIDEO_CODECS, true)) {
            $errors[] = "Unsupported video_codec '{$vCodec}'.";
        }
        if (!in_array($aCodec, self::ALLOWED_AUDIO_CODECS, true)) {
            $errors[] = "Unsupported audio_codec '{$aCodec}'.";
        }
        if (!in_array($format, self::ALLOWED_FORMATS, true)) {
            $errors[] = "Unsupported format '{$format}'.";
        }
        if (!in_array($res, self::ALLOWED_RESOLUTIONS, true)) {
            $errors[] = "Unsupported resolution '{$res}'.";
        }
        if ($fps < 24 || $fps > 60) {
            $errors[] = 'fps must be between 24 and 60.';
        }

        // Reject shell metacharacters anywhere in string fields
        $serialized = json_encode($config);
        if (preg_match('/[;&|`$<>]/', (string) $serialized)) {
            $errors[] = 'Disallowed shell metacharacters detected in render configuration.';
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * Validate FFprobe render output metadata before accepting a completed export.
     */
    public function validateRenderedOutput(array $outputMeta, string $expectedFingerprint): array
    {
        $errors = [];

        if (empty($outputMeta['file_path']) || !is_string($outputMeta['file_path'])) {
            $errors[] = 'Missing output file_path.';
        }
        if ((int) ($outputMeta['file_size'] ?? 0) <= 0) {
            $errors[] = 'Output file_size must be > 0 bytes.';
        }
        if ((float) ($outputMeta['duration'] ?? 0) <= 0.1) {
            $errors[] = 'Output duration must be > 0.1s.';
        }
        if (!in_array(strtolower((string) ($outputMeta['video_codec'] ?? '')), self::ALLOWED_VIDEO_CODECS, true)) {
            $errors[] = 'Invalid output video_codec.';
        }
        if (($outputMeta['timeline_fingerprint'] ?? '') !== $expectedFingerprint) {
            $errors[] = 'Rendered timeline_fingerprint does not match approved project fingerprint.';
        }
        if (isset($outputMeta['av_drift_ms']) && abs((float) $outputMeta['av_drift_ms']) >= QualityControlService::AV_SYNC_TOLERANCE_MS) {
            $errors[] = 'Output A/V drift exceeds 80ms tolerance.';
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }
}
