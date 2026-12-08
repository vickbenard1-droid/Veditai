<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Services\AudioProcessingService;
use App\Services\VideoProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AudioStudioController extends Controller
{
    public function __construct(
        protected AudioProcessingService $audioService,
        protected VideoProcessingService $videoService
    ) {}

    public function catalog()
    {
        return response()->json([
            'sfx_categories' => AudioProcessingService::sfxCategories(),
            'enhancement_presets' => [
                ['id' => 'podcast', 'label' => 'Podcast / Studio Voice', 'noise_reduction' => true, 'noise_strength' => 25, 'voice_enhance' => true],
                ['id' => 'outdoor', 'label' => 'Outdoor / Wind & Traffic', 'noise_reduction' => true, 'noise_strength' => 35, 'voice_enhance' => true],
                ['id' => 'natural', 'label' => 'Natural Light Clean', 'noise_reduction' => true, 'noise_strength' => 18, 'voice_enhance' => false],
            ],
        ]);
    }

    /**
     * Generate enhanced dialogue audio preview (MP3) for A/B comparison.
     */
    public function enhancePreview(Request $request, $mediaId)
    {
        $media = MediaFile::where('id', $mediaId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if (!$this->videoService->isAvailable()) {
            return response()->json(['engine' => 'client_wasm', 'message' => 'Run audio enhancement in browser FFmpeg.wasm on this host.'], 200);
        }

        $absIn = Storage::disk('public')->path($media->file_path);
        if (!is_file($absIn)) {
            return response()->json(['message' => 'Media file missing from storage.'], 404);
        }

        $relOut = "exports/{$request->user()->id}/audio_preview_" . Str::random(12) . '.mp3';
        $absOut = Storage::disk('public')->path($relOut);

        $res = $this->audioService->enhanceDialoguePreview($absIn, $absOut, [
            'noise_reduction' => $request->boolean('noise_reduction', true),
            'noise_strength' => (int) $request->input('noise_strength', 25),
            'voice_enhance' => $request->boolean('voice_enhance', true),
            'dialogue_volume' => (float) $request->input('dialogue_volume', 1.0),
        ]);

        return response()->json([
            'preview_url' => Storage::disk('public')->url($relOut),
            'file_size' => $res['file_size'],
            'duration' => $res['duration'],
        ], 201);
    }

    /**
     * Mix dialogue enhancement + background music (with auto-ducking & fades) + timed SFX onto video.
     */
    public function mix(Request $request)
    {
        $data = $request->validate([
            'video_media_id' => 'required|integer',
            'noise_reduction' => 'nullable|boolean',
            'noise_strength' => 'nullable|integer|min:10|max:40',
            'voice_enhance' => 'nullable|boolean',
            'dialogue_volume' => 'nullable|numeric|min:0|max:2',
            'music_media_id' => 'nullable|integer',
            'music_volume' => 'nullable|numeric|min:0|max:1.5',
            'music_start' => 'nullable|numeric|min:0',
            'music_fade_in' => 'nullable|numeric|min:0|max:5',
            'music_fade_out' => 'nullable|numeric|min:0|max:5',
            'auto_duck' => 'nullable|boolean',
            'sfx' => 'nullable|array',
            'sfx.*.media_id' => 'required_with:sfx|integer',
            'sfx.*.at_seconds' => 'required_with:sfx|numeric|min:0',
            'sfx.*.volume' => 'nullable|numeric|min:0|max:2',
            'sfx.*.trim_duration' => 'nullable|numeric|min:0.1|max:30',
        ]);

        if (!$this->videoService->isAvailable()) {
            return response()->json(['engine' => 'client_wasm', 'message' => 'Run audio mix in browser FFmpeg.wasm on this host.'], 200);
        }

        $userId = $request->user()->id;
        $video = MediaFile::where('id', $data['video_media_id'])->where('user_id', $userId)->firstOrFail();

        $musicConfig = null;
        if (!empty($data['music_media_id'])) {
            $musicMedia = MediaFile::where('id', $data['music_media_id'])->where('user_id', $userId)->firstOrFail();
            $musicConfig = [
                'path' => Storage::disk('public')->path($musicMedia->file_path),
                'volume' => (float) ($data['music_volume'] ?? 0.25),
                'start' => (float) ($data['music_start'] ?? 0.0),
                'fade_in' => (float) ($data['music_fade_in'] ?? 1.0),
                'fade_out' => (float) ($data['music_fade_out'] ?? 1.5),
                'auto_duck' => (bool) ($data['auto_duck'] ?? true),
            ];
        }

        $sfxList = [];
        foreach ((array) ($data['sfx'] ?? []) as $s) {
            $sMedia = MediaFile::where('id', $s['media_id'])->where('user_id', $userId)->first();
            if ($sMedia) {
                $sfxList[] = [
                    'path' => Storage::disk('public')->path($sMedia->file_path),
                    'at_seconds' => (float) $s['at_seconds'],
                    'volume' => (float) ($s['volume'] ?? 0.8),
                    'trim_duration' => isset($s['trim_duration']) ? (float) $s['trim_duration'] : null,
                ];
            }
        }

        $relOut = "exports/{$userId}/mixed_" . Str::random(14) . '.mp4';
        $absOut = Storage::disk('public')->path($relOut);

        $res = $this->audioService->mixAudioOntoVideo([
            'video_path' => Storage::disk('public')->path($video->file_path),
            'output_path' => $absOut,
            'noise_reduction' => (bool) ($data['noise_reduction'] ?? true),
            'noise_strength' => (int) ($data['noise_strength'] ?? 25),
            'voice_enhance' => (bool) ($data['voice_enhance'] ?? true),
            'dialogue_volume' => (float) ($data['dialogue_volume'] ?? 1.0),
            'music' => $musicConfig,
            'sfx' => $sfxList,
        ]);

        return response()->json([
            'download_url' => Storage::disk('public')->url($relOut),
            'file_size' => $res['file_size'],
            'duration' => $res['duration'],
            'width' => $res['width'],
            'height' => $res['height'],
        ], 201);
    }
}
