<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\Transcript;
use App\Services\SubtitleService;
use App\Services\VideoProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubtitleController extends Controller
{
    public function __construct(
        protected SubtitleService $subtitleService,
        protected VideoProcessingService $videoService
    ) {}

    public function presets()
    {
        return response()->json([
            'presets' => SubtitleService::subtitlePresets(),
        ]);
    }

    /**
     * Transcribe uploaded video/audio via OpenAI Whisper, detect speaker turns, and save SRT/VTT.
     */
    public function transcribe(Request $request, $mediaId)
    {
        $media = MediaFile::where('id', $mediaId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $request->validate([
            'language' => 'nullable|string|max:10',
            'audio_file' => 'nullable|file|max:25600', // optional browser-extracted audio blob
        ]);

        $userId = $request->user()->id;
        $tmpAudio = null;

        try {
            if ($request->hasFile('audio_file')) {
                $tmpRel = $request->file('audio_file')->storeAs("tmp/{$userId}", 'whisper_' . Str::random(12) . '.mp3', 'local');
                $audioPath = Storage::disk('local')->path($tmpRel);
                $tmpAudio = $audioPath;
            } else {
                $mediaAbs = Storage::disk('public')->path($media->file_path);
                if (!is_file($mediaAbs)) {
                    return response()->json(['message' => 'Media file missing from storage.'], 404);
                }
                if ($media->type === 'audio' && filesize($mediaAbs) < 24 * 1024 * 1024) {
                    $audioPath = $mediaAbs;
                } elseif ($this->videoService->isAvailable()) {
                    $tmpAudio = storage_path('app/tmp/whisper_' . Str::random(12) . '.mp3');
                    $audioPath = $this->subtitleService->extractAudioForTranscription($mediaAbs, $tmpAudio);
                } else {
                    return response()->json([
                        'message' => 'Upload browser-extracted audio_file (mp3/wav) for transcription on hosts without server FFmpeg.',
                    ], 422);
                }
            }

            $result = $this->subtitleService->transcribeWithOpenAi($audioPath, $request->input('language'));

            $base = "subtitles/{$userId}/media_{$media->id}_" . Str::random(8);
            $srtRel = "{$base}.srt";
            $vttRel = "{$base}.vtt";

            Storage::disk('public')->put($srtRel, $this->subtitleService->generateSrt($result['segments'], $result['speakers']));
            Storage::disk('public')->put($vttRel, $this->subtitleService->generateVtt($result['segments'], $result['speakers']));

            $transcript = Transcript::updateOrCreate(
                ['media_file_id' => $media->id, 'user_id' => $userId],
                [
                    'language' => $result['language'],
                    'provider' => 'openai_whisper',
                    'full_text' => $result['full_text'],
                    'segments_json' => $result['segments'],
                    'speakers_json' => $result['speakers'],
                    'srt_path' => $srtRel,
                    'vtt_path' => $vttRel,
                    'status' => 'completed',
                    'error_message' => null,
                ]
            );

            return response()->json([
                'transcript' => $transcript,
                'srt_url' => Storage::disk('public')->url($srtRel),
                'vtt_url' => Storage::disk('public')->url($vttRel),
            ], 201);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Transcription failed: ' . $e->getMessage()], 422);
        } finally {
            if ($tmpAudio && is_file($tmpAudio)) {
                @unlink($tmpAudio);
            }
        }
    }

    public function show(Request $request, $id)
    {
        $transcript = Transcript::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return response()->json([
            'transcript' => $transcript,
            'srt_url' => $transcript->srt_path ? Storage::disk('public')->url($transcript->srt_path) : null,
            'vtt_url' => $transcript->vtt_path ? Storage::disk('public')->url($transcript->vtt_path) : null,
        ]);
    }

    /**
     * Edit transcript segments, timestamps, speaker names, or subtitle style and regenerate SRT/VTT.
     */
    public function update(Request $request, $id)
    {
        $transcript = Transcript::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $data = $request->validate([
            'segments' => 'nullable|array',
            'segments.*.start' => 'required_with:segments|numeric|min:0',
            'segments.*.end' => 'required_with:segments|numeric|min:0',
            'segments.*.text' => 'required_with:segments|string',
            'segments.*.speaker' => 'nullable|string|max:40',
            'speakers' => 'nullable|array',
            'style_preset' => 'nullable|string|max:40',
            'style_config' => 'nullable|array',
            'include_speaker_labels' => 'nullable|boolean',
        ]);

        $segments = $data['segments'] ?? $transcript->segments_json ?? [];
        $speakers = $data['speakers'] ?? $transcript->speakers_json ?? [];
        $includeLabels = (bool) ($data['include_speaker_labels'] ?? false);

        $fullText = collect($segments)->pluck('text')->map(fn($t) => trim((string) $t))->filter()->implode(' ');

        $srtRel = $transcript->srt_path ?: "subtitles/{$request->user()->id}/transcript_{$transcript->id}.srt";
        $vttRel = $transcript->vtt_path ?: "subtitles/{$request->user()->id}/transcript_{$transcript->id}.vtt";

        Storage::disk('public')->put($srtRel, $this->subtitleService->generateSrt($segments, $speakers, $includeLabels));
        Storage::disk('public')->put($vttRel, $this->subtitleService->generateVtt($segments, $speakers, $includeLabels));

        $transcript->update([
            'full_text' => $fullText,
            'segments_json' => $segments,
            'speakers_json' => $speakers,
            'style_preset' => $data['style_preset'] ?? $transcript->style_preset,
            'style_config_json' => $data['style_config'] ?? $transcript->style_config_json,
            'srt_path' => $srtRel,
            'vtt_path' => $vttRel,
        ]);

        return response()->json([
            'transcript' => $transcript,
            'srt_url' => Storage::disk('public')->url($srtRel),
            'vtt_url' => Storage::disk('public')->url($vttRel),
        ]);
    }

    /**
     * Download SRT or VTT directly.
     */
    public function export(Request $request, $id, string $format)
    {
        $transcript = Transcript::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $fmt = strtolower($format);
        if (!in_array($fmt, ['srt', 'vtt'], true)) {
            return response()->json(['message' => 'Format must be srt or vtt.'], 422);
        }

        $segments = $transcript->segments_json ?? [];
        $speakers = $transcript->speakers_json ?? [];
        $content = $fmt === 'srt'
            ? $this->subtitleService->generateSrt($segments, $speakers)
            : $this->subtitleService->generateVtt($segments, $speakers);

        $mime = $fmt === 'srt' ? 'application/x-subrip' : 'text/vtt';

        return response($content, 200, [
            'Content-Type' => "{$mime}; charset=UTF-8",
            'Content-Disposition' => "attachment; filename=\"vedit_subtitles_{$transcript->id}.{$fmt}\"",
        ]);
    }

    /**
     * Burn styled ASS subtitles into the media video using FFmpeg.
     */
    public function burn(Request $request, $id)
    {
        $transcript = Transcript::with('mediaFile')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if (!$this->videoService->isAvailable()) {
            return response()->json(['engine' => 'client_wasm', 'message' => 'Use browser FFmpeg.wasm burn-in on this host.'], 200);
        }

        $mediaAbs = Storage::disk('public')->path($transcript->mediaFile->file_path);
        if (!is_file($mediaAbs)) {
            return response()->json(['message' => 'Source video not found.'], 404);
        }

        $meta = $this->videoService->probe($mediaAbs);
        $assContent = $this->subtitleService->generateAss(
            $transcript->segments_json ?? [],
            $request->input('style_preset', $transcript->style_preset ?: 'clean_minimal'),
            (array) $request->input('style_config', $transcript->style_config_json ?? []),
            $transcript->speakers_json ?? [],
            $meta['width'] ?: 1920,
            $meta['height'] ?: 1080
        );

        $assTmp = storage_path('app/tmp/sub_' . Str::random(12) . '.ass');
        @mkdir(dirname($assTmp), 0775, true);
        file_put_contents($assTmp, $assContent);

        $relOut = "exports/{$request->user()->id}/subtitled_" . Str::random(14) . '.mp4';
        $absOut = Storage::disk('public')->path($relOut);

        try {
            $res = $this->subtitleService->burnSubtitles($mediaAbs, $assTmp, $absOut);
            return response()->json([
                'download_url' => Storage::disk('public')->url($relOut),
                'file_size' => $res['file_size'],
                'duration' => $res['duration'],
                'width' => $res['width'],
                'height' => $res['height'],
            ], 201);
        } finally {
            @unlink($assTmp);
        }
    }
}
