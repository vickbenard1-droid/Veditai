<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class SubtitleService
{
    protected string $ffmpegBin;

    public function __construct(protected VideoProcessingService $videoService)
    {
        $this->ffmpegBin = (string) env('FFMPEG_BIN', 'ffmpeg');
    }

    /**
     * 7 professional visual subtitle presets.
     */
    public static function subtitlePresets(): array
    {
        return [
            'clean_minimal' => [
                'label' => 'Clean Minimal',
                'font_family' => 'Arial',
                'font_size' => 42,
                'bold' => false,
                'font_color' => '#FFFFFF',
                'bg_color' => '#000000',
                'bg_opacity' => 0.55,
                'outline' => 1.5,
                'shadow' => 1,
                'alignment' => 'bottom',
                'animation' => 'none',
            ],
            'bold_social' => [
                'label' => 'Bold Social Media',
                'font_family' => 'Arial',
                'font_size' => 58,
                'bold' => true,
                'font_color' => '#FFFFFF',
                'bg_color' => '#000000',
                'bg_opacity' => 0.0,
                'outline' => 4.0,
                'shadow' => 2,
                'alignment' => 'center_lower',
                'animation' => 'pop',
            ],
            'karaoke' => [
                'label' => 'Karaoke (Word Highlight)',
                'font_family' => 'Arial',
                'font_size' => 54,
                'bold' => true,
                'font_color' => '#FACC15',
                'secondary_color' => '#FFFFFF',
                'bg_color' => '#000000',
                'bg_opacity' => 0.35,
                'outline' => 3.0,
                'shadow' => 1,
                'alignment' => 'center_lower',
                'animation' => 'karaoke',
            ],
            'cinematic' => [
                'label' => 'Cinematic',
                'font_family' => 'Georgia',
                'font_size' => 40,
                'bold' => false,
                'font_color' => '#F3F4F6',
                'bg_color' => '#000000',
                'bg_opacity' => 0.0,
                'outline' => 1.5,
                'shadow' => 2,
                'alignment' => 'bottom',
                'animation' => 'none',
            ],
            'documentary' => [
                'label' => 'Documentary',
                'font_family' => 'Arial',
                'font_size' => 40,
                'bold' => false,
                'font_color' => '#FEF3C7',
                'bg_color' => '#111827',
                'bg_opacity' => 0.72,
                'outline' => 1.0,
                'shadow' => 0,
                'alignment' => 'bottom',
                'animation' => 'none',
            ],
            'corporate' => [
                'label' => 'Corporate',
                'font_family' => 'Arial',
                'font_size' => 38,
                'bold' => true,
                'font_color' => '#FFFFFF',
                'bg_color' => '#1E293B',
                'bg_opacity' => 0.80,
                'outline' => 0.0,
                'shadow' => 0,
                'alignment' => 'bottom',
                'animation' => 'none',
            ],
            'highlighted_keywords' => [
                'label' => 'Highlighted Keywords',
                'font_family' => 'Arial',
                'font_size' => 52,
                'bold' => true,
                'font_color' => '#A855F7',
                'bg_color' => '#0B0F19',
                'bg_opacity' => 0.65,
                'outline' => 2.5,
                'shadow' => 1,
                'alignment' => 'center_lower',
                'animation' => 'keyword',
            ],
        ];
    }

    /**
     * Extract compact 16kHz mono MP3 audio from video for Whisper transcription.
     */
    public function extractAudioForTranscription(string $videoPath, string $outputMp3Path): string
    {
        @mkdir(dirname($outputMp3Path), 0775, true);

        $p = new Process([
            $this->ffmpegBin, '-y', '-hide_banner', '-loglevel', 'error',
            '-i', $videoPath,
            '-vn',
            '-ac', '1',
            '-ar', '16000',
            '-b:a', '64k',
            $outputMp3Path,
        ]);
        $p->setTimeout(120);
        $p->run();

        if (!$p->isSuccessful() || !is_file($outputMp3Path)) {
            throw new \RuntimeException('Audio extraction failed: ' . trim($p->getErrorOutput()));
        }

        return $outputMp3Path;
    }

    /**
     * Transcribe an audio file via OpenAI Whisper (/v1/audio/transcriptions) with word & segment timestamps.
     */
    public function transcribeWithOpenAi(string $audioPath, ?string $language = null): array
    {
        $apiKey = SystemSetting::get('ai_api_key', config('vedit.ai_key'));
        if (empty($apiKey)) {
            throw new \RuntimeException('OpenAI API key is not configured in Developer Control Centre.');
        }

        $req = Http::withToken($apiKey)
            ->timeout(180)
            ->attach('file', file_get_contents($audioPath), basename($audioPath));

        $fields = [
            'model' => 'whisper-1',
            'response_format' => 'verbose_json',
            'timestamp_granularities[]' => 'segment',
        ];
        if (!empty($language)) {
            $fields['language'] = $language;
        }

        $res = $req->post('https://api.openai.com/v1/audio/transcriptions', $fields);

        if (!$res->ok()) {
            $err = data_get($res->json(), 'error.message') ?: $res->body();
            throw new \RuntimeException('OpenAI Whisper HTTP ' . $res->status() . ': ' . $err);
        }

        $json = $res->json();
        $rawSegments = (array) ($json['segments'] ?? []);
        $segments = [];
        foreach ($rawSegments as $idx => $seg) {
            $segments[] = [
                'id' => $idx + 1,
                'start' => round((float) ($seg['start'] ?? 0), 3),
                'end' => round((float) ($seg['end'] ?? 0), 3),
                'text' => trim((string) ($seg['text'] ?? '')),
                'speaker' => 'speaker_1',
            ];
        }

        [$diarized, $speakers] = $this->assignSpeakers($segments);

        return [
            'language' => (string) ($json['language'] ?? ($language ?: 'en')),
            'full_text' => trim((string) ($json['text'] ?? '')),
            'segments' => $diarized,
            'speakers' => $speakers,
        ];
    }

    /**
     * Speaker-turn diarization heuristic distinguishing voice turns by pause/gap boundaries.
     * Distinguishes voices generically (Speaker 1, Speaker 2...) without claiming personal identities.
     */
    public function assignSpeakers(array $segments, float $turnGapSec = 1.4): array
    {
        $currentSpeakerIdx = 1;
        $prevEnd = null;
        $speakers = [
            'speaker_1' => ['label' => 'Speaker 1', 'color' => '#FFFFFF'],
        ];
        $palette = ['#FFFFFF', '#FACC15', '#38BDF8', '#A78BFA', '#34D399'];

        foreach ($segments as $i => &$seg) {
            $start = (float) ($seg['start'] ?? 0);
            if ($prevEnd !== null && ($start - $prevEnd) >= $turnGapSec) {
                $currentSpeakerIdx = ($currentSpeakerIdx % 2) + 1;
                $key = "speaker_{$currentSpeakerIdx}";
                if (!isset($speakers[$key])) {
                    $speakers[$key] = [
                        'label' => "Speaker {$currentSpeakerIdx}",
                        'color' => $palette[($currentSpeakerIdx - 1) % count($palette)],
                    ];
                }
            }
            $seg['speaker'] = $seg['speaker'] ?? "speaker_{$currentSpeakerIdx}";
            if ($prevEnd !== null && ($start - $prevEnd) >= $turnGapSec) {
                $seg['speaker'] = "speaker_{$currentSpeakerIdx}";
            }
            $prevEnd = (float) ($seg['end'] ?? $start);
        }

        return [$segments, $speakers];
    }

    /**
     * Format seconds to SRT timestamp (HH:MM:SS,mmm).
     */
    protected function fmtSrtTime(float $sec): string
    {
        $ms = (int) round(($sec - floor($sec)) * 1000);
        $total = (int) floor($sec);
        $h = intdiv($total, 3600);
        $m = intdiv($total % 3600, 60);
        $s = $total % 60;
        return sprintf('%02d:%02d:%02d,%03d', $h, $m, $s, $ms);
    }

    /**
     * Format seconds to WebVTT timestamp (HH:MM:SS.mmm).
     */
    protected function fmtVttTime(float $sec): string
    {
        return str_replace(',', '.', $this->fmtSrtTime($sec));
    }

    /**
     * Format seconds to ASS timestamp (H:MM:SS.cc).
     */
    protected function fmtAssTime(float $sec): string
    {
        $cs = (int) round(($sec - floor($sec)) * 100);
        $total = (int) floor($sec);
        if ($cs >= 100) {
            $cs = 0;
            $total++;
        }
        $h = intdiv($total, 3600);
        $m = intdiv($total % 3600, 60);
        $s = $total % 60;
        return sprintf('%d:%02d:%02d.%02d', $h, $m, $s, $cs);
    }

    /**
     * Convert #RRGGBB + opacity (0..1) into ASS &HAABBGGRR format.
     */
    protected function hexToAssColor(string $hex, float $opacity = 1.0): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            $hex = 'FFFFFF';
        }
        $r = substr($hex, 0, 2);
        $g = substr($hex, 2, 2);
        $b = substr($hex, 4, 2);
        $alpha = (int) round((1.0 - max(0.0, min(1.0, $opacity))) * 255);
        return sprintf('&H%02X%s%s%s', $alpha, strtoupper($b), strtoupper($g), strtoupper($r));
    }

    /**
     * Wrap subtitle text cleanly for readability.
     */
    protected function wrapText(string $text, int $maxChars = 42, string $newline = "\n"): string
    {
        return wordwrap(trim($text), $maxChars, $newline, false);
    }

    public function generateSrt(array $segments, array $speakers = [], bool $includeSpeakers = false): string
    {
        $lines = [];
        foreach ($segments as $idx => $seg) {
            $text = trim((string) ($seg['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            if ($includeSpeakers && !empty($seg['speaker'])) {
                $label = $speakers[$seg['speaker']]['label'] ?? $seg['speaker'];
                $text = "[{$label}] {$text}";
            }
            $lines[] = ($idx + 1)
                . "\n" . $this->fmtSrtTime((float) $seg['start']) . ' --> ' . $this->fmtSrtTime((float) $seg['end'])
                . "\n" . $this->wrapText($text, 42, "\n") . "\n";
        }
        return implode("\n", $lines);
    }

    public function generateVtt(array $segments, array $speakers = [], bool $includeSpeakers = false): string
    {
        $out = "WEBVTT\n\n";
        foreach ($segments as $seg) {
            $text = trim((string) ($seg['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            if ($includeSpeakers && !empty($seg['speaker'])) {
                $label = $speakers[$seg['speaker']]['label'] ?? $seg['speaker'];
                $text = "<v {$label}>{$text}";
            }
            $out .= $this->fmtVttTime((float) $seg['start']) . ' --> ' . $this->fmtVttTime((float) $seg['end']) . "\n"
                . $this->wrapText($text, 42, "\n") . "\n\n";
        }
        return $out;
    }

    /**
     * Generate styled ASS subtitle file adapted to video aspect ratio & speaker styles.
     */
    public function generateAss(
        array $segments,
        string $presetKey = 'clean_minimal',
        array $styleOverrides = [],
        array $speakers = [],
        int $videoWidth = 1920,
        int $videoHeight = 1080
    ): string {
        $presets = self::subtitlePresets();
        $style = array_merge($presets[$presetKey] ?? $presets['clean_minimal'], $styleOverrides);

        $font = $style['font_family'] ?? 'Arial';
        $fontSize = (int) ($style['font_size'] ?? 42);
        $bold = !empty($style['bold']) ? -1 : 0;
        $primaryColor = $this->hexToAssColor($style['font_color'] ?? '#FFFFFF', 1.0);
        $secondaryColor = $this->hexToAssColor($style['secondary_color'] ?? '#FACC15', 1.0);
        $outlineColor = $this->hexToAssColor('#000000', 1.0);
        $bgOpacity = (float) ($style['bg_opacity'] ?? 0.55);
        $backColor = $this->hexToAssColor($style['bg_color'] ?? '#000000', $bgOpacity);
        $borderStyle = $bgOpacity > 0.05 ? 3 : 1; // 3 = opaque box, 1 = outline + shadow
        $outline = (float) ($style['outline'] ?? 1.5);
        $shadow = (float) ($style['shadow'] ?? 1.0);

        $isVertical = $videoHeight > $videoWidth;
        $marginV = ($style['alignment'] ?? 'bottom') === 'center_lower'
            ? (int) round($videoHeight * ($isVertical ? 0.22 : 0.16))
            : (int) round($videoHeight * 0.07);
        $marginH = (int) round($videoWidth * 0.06);
        $maxChars = $isVertical ? 28 : 44;

        $ass = "[Script Info]\n";
        $ass .= "ScriptType: v4.00+\n";
        $ass .= "PlayResX: {$videoWidth}\n";
        $ass .= "PlayResY: {$videoHeight}\n";
        $ass .= "WrapStyle: 0\n\n";

        $ass .= "[V4+ Styles]\n";
        $ass .= "Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n";
        $ass .= "Style: Default,{$font},{$fontSize},{$primaryColor},{$secondaryColor},{$outlineColor},{$backColor},{$bold},0,0,0,100,100,0,0,{$borderStyle},{$outline},{$shadow},2,{$marginH},{$marginH},{$marginV},1\n\n";

        $ass .= "[Events]\n";
        $ass .= "Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n";

        foreach ($segments as $seg) {
            $rawText = trim((string) ($seg['text'] ?? ''));
            if ($rawText === '') {
                continue;
            }
            $wrapped = $this->wrapText($rawText, $maxChars, '\N');
            $speakerKey = $seg['speaker'] ?? '';
            $speakerColorHex = $speakers[$speakerKey]['color'] ?? null;
            $prefix = '';
            if ($speakerColorHex && strtoupper($speakerColorHex) !== strtoupper($style['font_color'] ?? '#FFFFFF')) {
                $prefix = '{\\c' . $this->hexToAssColor($speakerColorHex, 1.0) . '}';
            }

            $ass .= sprintf(
                "Dialogue: 0,%s,%s,Default,%s,0,0,0,,%s%s\n",
                $this->fmtAssTime((float) $seg['start']),
                $this->fmtAssTime((float) $seg['end']),
                $speakerKey,
                $prefix,
                $wrapped
            );
        }

        return $ass;
    }

    /**
     * Burn styled ASS subtitles directly into video MP4 using FFmpeg.
     */
    public function burnSubtitles(string $videoPath, string $assPath, string $outputPath): array
    {
        @mkdir(dirname($outputPath), 0775, true);

        // Escape Windows drive colon and backslashes for FFmpeg libass filter
        $escapedAss = str_replace('\\', '/', $assPath);
        $escapedAss = preg_replace('/^([A-Za-z]):/', '$1\\:', $escapedAss);
        $escapedAss = str_replace("'", "\\'", $escapedAss);

        $p = new Process([
            $this->ffmpegBin, '-y', '-hide_banner',
            '-i', $videoPath,
            '-vf', "ass='{$escapedAss}'",
            '-c:v', 'libx264',
            '-preset', 'fast',
            '-crf', '22',
            '-c:a', 'copy',
            '-movflags', '+faststart',
            $outputPath,
        ]);
        $p->setTimeout(300);
        $p->run();

        if (!$p->isSuccessful() || !is_file($outputPath)) {
            throw new \RuntimeException('Subtitle burn-in failed: ' . substr(trim($p->getErrorOutput()), -800));
        }

        $meta = $this->videoService->probe($outputPath);

        return [
            'output_path' => $outputPath,
            'file_size' => filesize($outputPath),
            'duration' => $meta['duration'],
            'width' => $meta['width'],
            'height' => $meta['height'],
        ];
    }
}
