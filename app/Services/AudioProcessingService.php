<?php

namespace App\Services;

use Symfony\Component\Process\Process;

class AudioProcessingService
{
    protected string $ffmpegBin;

    public function __construct(protected VideoProcessingService $videoService)
    {
        $this->ffmpegBin = (string) env('FFMPEG_BIN', 'ffmpeg');
    }

    public static function sfxCategories(): array
    {
        return [
            ['id' => 'transitions', 'label' => 'Transitions'],
            ['id' => 'cinematic', 'label' => 'Cinematic'],
            ['id' => 'whoosh', 'label' => 'Whoosh'],
            ['id' => 'impact', 'label' => 'Impact'],
            ['id' => 'environment', 'label' => 'Environment'],
            ['id' => 'notifications', 'label' => 'Notifications'],
            ['id' => 'ambient', 'label' => 'Ambient'],
            ['id' => 'documentary', 'label' => 'Documentary'],
        ];
    }

    /**
     * Build FFmpeg audio filter chain for noise removal and voice enhancement.
     */
    public function buildDialogueFilter(array $opts = []): string
    {
        $filters = ['aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo'];

        if (!empty($opts['noise_reduction'])) {
            $strength = max(10, min(40, (int) ($opts['noise_strength'] ?? 25)));
            $filters[] = 'highpass=f=80';
            $filters[] = 'lowpass=f=12000';
            $filters[] = "afftdn=nf=-{$strength}";
        }

        if (!empty($opts['voice_enhance'])) {
            // Presence boost + gentle compression + broadcast loudness normalization (-16 LUFS)
            $filters[] = 'equalizer=f=2800:width_type=o:width=1.5:g=2.5';
            $filters[] = 'acompressor=threshold=-20dB:ratio=3:attack=10:release=120';
            $filters[] = 'loudnorm=I=-16:TP=-1.5:LRA=11';
        }

        $vol = isset($opts['dialogue_volume']) ? max(0.0, min(2.0, (float) $opts['dialogue_volume'])) : 1.0;
        if (abs($vol - 1.0) > 0.01) {
            $filters[] = sprintf('volume=%.3f', $vol);
        }

        return implode(',', $filters);
    }

    /**
     * Generate an enhanced audio-only preview (MP3) so users can A/B compare original vs processed dialogue.
     */
    public function enhanceDialoguePreview(string $inputPath, string $outputMp3Path, array $opts = []): array
    {
        @mkdir(dirname($outputMp3Path), 0775, true);
        $filter = $this->buildDialogueFilter($opts);

        $p = new Process([
            $this->ffmpegBin, '-y', '-hide_banner',
            '-i', $inputPath,
            '-vn',
            '-af', $filter,
            '-c:a', 'libmp3lame',
            '-b:a', '192k',
            $outputMp3Path,
        ]);
        $p->setTimeout(180);
        $p->run();

        if (!$p->isSuccessful() || !is_file($outputMp3Path)) {
            throw new \RuntimeException('Audio enhancement failed: ' . substr(trim($p->getErrorOutput()), -600));
        }

        $meta = $this->videoService->probe($outputMp3Path);

        return [
            'output_path' => $outputMp3Path,
            'file_size' => filesize($outputMp3Path),
            'duration' => $meta['duration'],
        ];
    }

    /**
     * Mix dialogue (with optional noise reduction & voice enhancement), background music
     * (with fade-in/out & automatic speech ducking via sidechaincompress), and timed SFX onto a video.
     */
    public function mixAudioOntoVideo(array $options): array
    {
        $videoPath = $options['video_path'] ?? '';
        $outputPath = $options['output_path'] ?? '';
        if (!is_file($videoPath) || empty($outputPath)) {
            throw new \InvalidArgumentException('Valid video_path and output_path are required.');
        }

        @mkdir(dirname($outputPath), 0775, true);
        $videoMeta = $this->videoService->probe($videoPath);
        $videoDur = max(0.5, (float) $videoMeta['duration']);

        $args = [$this->ffmpegBin, '-y', '-hide_banner', '-i', $videoPath];
        $nextIdx = 1;
        $filterParts = [];

        // 1. Dialogue track (input 0)
        $dialogueFilter = $this->buildDialogueFilter([
            'noise_reduction' => !empty($options['noise_reduction']),
            'noise_strength' => $options['noise_strength'] ?? 25,
            'voice_enhance' => !empty($options['voice_enhance']),
            'dialogue_volume' => $options['dialogue_volume'] ?? 1.0,
        ]);

        $hasMusic = !empty($options['music']['path']) && is_file($options['music']['path']);
        $autoDuck = $hasMusic && !empty($options['music']['auto_duck']);

        if ($autoDuck) {
            // Split dialogue into main mix stream and sidechain trigger stream
            $filterParts[] = "[0:a]{$dialogueFilter},asplit=2[dlg_main][dlg_sc]";
            $mixInputs = ['[dlg_main]'];
        } else {
            $filterParts[] = "[0:a]{$dialogueFilter}[dlg_main]";
            $mixInputs = ['[dlg_main]'];
        }

        // 2. Background music track (optional)
        if ($hasMusic) {
            $music = $options['music'];
            $mIdx = $nextIdx++;
            $args[] = '-stream_loop';
            $args[] = '-1';
            $args[] = '-i';
            $args[] = $music['path'];

            $mStart = max(0.0, (float) ($music['start'] ?? 0.0));
            $mVol = max(0.0, min(1.5, (float) ($music['volume'] ?? 0.25)));
            $fadeIn = max(0.0, min(5.0, (float) ($music['fade_in'] ?? 1.0)));
            $fadeOut = max(0.0, min(5.0, (float) ($music['fade_out'] ?? 1.5)));
            $fadeOutStart = max(0.0, round($videoDur - $fadeOut, 3));

            $mChain = [
                'aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo',
                sprintf('atrim=start=%.3f:duration=%.3f', $mStart, $videoDur),
                'asetpts=PTS-STARTPTS',
                sprintf('volume=%.3f', $mVol),
            ];
            if ($fadeIn > 0.05) {
                $mChain[] = sprintf('afade=t=in:st=0:d=%.3f', $fadeIn);
            }
            if ($fadeOut > 0.05 && $fadeOutStart > 0) {
                $mChain[] = sprintf('afade=t=out:st=%.3f:d=%.3f', $fadeOutStart, $fadeOut);
            }

            if ($autoDuck) {
                $filterParts[] = "[{$mIdx}:a]" . implode(',', $mChain) . "[mus_pre]";
                // Sidechain compression ducks music smoothly whenever dialogue is active
                $filterParts[] = "[mus_pre][dlg_sc]sidechaincompress=threshold=0.03:ratio=6:attack=40:release=350[mus_out]";
                $mixInputs[] = '[mus_out]';
            } else {
                $filterParts[] = "[{$mIdx}:a]" . implode(',', $mChain) . "[mus_out]";
                $mixInputs[] = '[mus_out]';
            }
        }

        // 3. Timed Sound Effects (optional array)
        foreach ((array) ($options['sfx'] ?? []) as $sIdx => $sfx) {
            if (empty($sfx['path']) || !is_file($sfx['path'])) {
                continue;
            }
            $inIdx = $nextIdx++;
            $args[] = '-i';
            $args[] = $sfx['path'];

            $delayMs = (int) round(max(0.0, (float) ($sfx['at_seconds'] ?? 0.0)) * 1000);
            $sVol = max(0.0, min(2.0, (float) ($sfx['volume'] ?? 0.8)));
            $sChain = [
                'aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo',
            ];
            if (!empty($sfx['trim_duration']) && (float) $sfx['trim_duration'] > 0.05) {
                $sChain[] = sprintf('atrim=duration=%.3f', (float) $sfx['trim_duration']);
                $sChain[] = 'asetpts=PTS-STARTPTS';
            }
            $sChain[] = sprintf('volume=%.3f', $sVol);
            if ($delayMs > 0) {
                $sChain[] = "adelay={$delayMs}|{$delayMs}";
            }

            $label = "[sfx_{$sIdx}]";
            $filterParts[] = "[{$inIdx}:a]" . implode(',', $sChain) . $label;
            $mixInputs[] = $label;
        }

        // 4. Final mix + anti-clipping limiter
        if (count($mixInputs) === 1) {
            $filterParts[] = "[dlg_main]alimiter=limit=0.95[aout]";
        } else {
            $cnt = count($mixInputs);
            $filterParts[] = implode('', $mixInputs) . "amix=inputs={$cnt}:duration=first:dropout_transition=2:normalize=0,alimiter=limit=0.95[aout]";
        }

        $args[] = '-filter_complex';
        $args[] = implode(';', $filterParts);
        $args[] = '-map';
        $args[] = '0:v:0';
        $args[] = '-map';
        $args[] = '[aout]';
        $args[] = '-c:v';
        $args[] = 'copy';
        $args[] = '-c:a';
        $args[] = 'aac';
        $args[] = '-b:a';
        $args[] = '192k';
        $args[] = '-shortest';
        $args[] = '-movflags';
        $args[] = '+faststart';
        $args[] = $outputPath;

        $p = new Process($args);
        $p->setTimeout(300);
        $p->run();

        if (!$p->isSuccessful() || !is_file($outputPath)) {
            throw new \RuntimeException('Audio mix failed: ' . substr(trim($p->getErrorOutput()), -800));
        }

        $outMeta = $this->videoService->probe($outputPath);

        return [
            'output_path' => $outputPath,
            'file_size' => filesize($outputPath),
            'duration' => $outMeta['duration'],
            'width' => $outMeta['width'],
            'height' => $outMeta['height'],
        ];
    }
}
