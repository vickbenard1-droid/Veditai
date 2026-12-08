<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\ProjectExport;
use App\Services\SocialPublishingService;
use App\Services\VideoProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SocialStudioController extends Controller
{
    public function __construct(
        protected SocialPublishingService $socialService,
        protected VideoProcessingService $videoService
    ) {}

    public function presets()
    {
        return response()->json([
            'platforms' => SocialPublishingService::platformPresets(),
        ]);
    }

    public function export(Request $request)
    {
        $data = $request->validate([
            'media_id' => 'required|integer',
            'project_id' => 'nullable|integer|exists:projects,id',
            'preset' => 'required|string|max:50',
            'aspect_ratio' => 'nullable|string|in:16:9,9:16,1:1,4:5,4:3',
            'width' => 'nullable|integer|min:240|max:3840',
            'height' => 'nullable|integer|min:240|max:3840',
            'focus_x' => 'nullable|numeric|min:0|max:1',
            'focus_y' => 'nullable|numeric|min:0|max:1',
            'color_preset' => 'nullable|string',
        ]);

        if (!$this->videoService->isAvailable()) {
            return response()->json(['engine' => 'client_wasm', 'message' => 'Run social export in browser FFmpeg.wasm on this host.'], 200);
        }

        $userId = $request->user()->id;
        $media = MediaFile::where('id', $data['media_id'])->where('user_id', $userId)->firstOrFail();

        $slug = Str::random(14);
        $relOut = "exports/{$userId}/{$data['preset']}_{$slug}.mp4";
        $relThumb = "exports/{$userId}/{$data['preset']}_{$slug}.jpg";

        $res = $this->socialService->exportForPlatform([
            'video_path' => Storage::disk('public')->path($media->file_path),
            'output_path' => Storage::disk('public')->path($relOut),
            'thumbnail_path' => Storage::disk('public')->path($relThumb),
            'preset' => $data['preset'],
            'aspect_ratio' => $data['aspect_ratio'] ?? null,
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'focus_x' => $data['focus_x'] ?? 0.5,
            'focus_y' => $data['focus_y'] ?? 0.5,
            'color_preset' => $data['color_preset'] ?? 'natural',
        ]);

        $export = ProjectExport::create([
            'project_id' => $data['project_id'] ?? null,
            'user_id' => $userId,
            'preset' => $res['preset'],
            'aspect_ratio' => $res['aspect_ratio'],
            'width' => $res['width'],
            'height' => $res['height'],
            'file_path' => $relOut,
            'file_size' => $res['file_size'],
            'duration' => $res['duration'],
            'status' => 'completed',
            'progress_percent' => 100,
            'current_stage' => 'Exported for ' . $res['preset'],
        ]);

        return response()->json([
            'export' => $export,
            'download_url' => Storage::disk('public')->url($relOut),
            'thumbnail_url' => Storage::disk('public')->url($relThumb),
        ], 201);
    }

    public function publishingPack(Request $request)
    {
        $data = $request->validate([
            'platform' => 'required|string|max:50',
            'topic' => 'nullable|string|max:200',
            'project_name' => 'nullable|string|max:200',
            'transcript' => 'nullable|string|max:10000',
        ]);

        $pack = $this->socialService->generatePublishingPack($data);

        return response()->json(['publishing_pack' => $pack]);
    }
}
