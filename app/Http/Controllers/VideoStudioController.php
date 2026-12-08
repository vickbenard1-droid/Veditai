<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\ProjectExport;
use App\Models\VideoAnalysis;
use App\Services\AiEditPlanService;
use App\Services\VideoProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VideoStudioController extends Controller
{
    public function __construct(
        protected VideoProcessingService $videoService,
        protected AiEditPlanService $planService
    ) {}

    /**
     * Return all editing styles, color grading presets, transitions, and engine availability.
     */
    public function presets()
    {
        return response()->json([
            'server_ffmpeg_available' => $this->videoService->isAvailable(),
            'editing_styles' => AiEditPlanService::editingStyles(),
            'color_presets' => VideoProcessingService::colorGradingPresets(),
            'transitions' => [
                ['id' => 'cut', 'label' => 'Hard Cut'],
                ['id' => 'dissolve', 'label' => 'Cross Dissolve'],
                ['id' => 'fade', 'label' => 'Smooth Fade'],
                ['id' => 'fadeblack', 'label' => 'Fade to Black'],
                ['id' => 'slideleft', 'label' => 'Slide Left'],
                ['id' => 'slideright', 'label' => 'Slide Right'],
                ['id' => 'zoomin', 'label' => 'Zoom In'],
            ],
            'aspect_ratios' => [
                ['id' => '16:9', 'label' => 'Landscape (YouTube)', 'width' => 1920, 'height' => 1080],
                ['id' => '9:16', 'label' => 'Vertical (Reels / TikTok / Shorts)', 'width' => 1080, 'height' => 1920],
                ['id' => '1:1', 'label' => 'Square (IG / FB Feed)', 'width' => 1080, 'height' => 1080],
                ['id' => '4:5', 'label' => 'Portrait (IG / FB Feed)', 'width' => 1080, 'height' => 1350],
                ['id' => '4:3', 'label' => 'Classic (Presentation)', 'width' => 1440, 'height' => 1080],
            ],
        ]);
    }

    /**
     * Analyze an uploaded video file (FFprobe + silence detection + scene & black-frame detection).
     */
    public function analyzeMedia(Request $request, $id)
    {
        $media = MediaFile::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $request->validate([
            'silence_threshold_db' => 'nullable|numeric|min:-60|max:-10',
            'min_silence_duration' => 'nullable|numeric|min:0.2|max:5.0',
            'pad_before' => 'nullable|numeric|min:0|max:1.0',
            'pad_after' => 'nullable|numeric|min:0|max:1.0',
            'scene_threshold' => 'nullable|numeric|min:0.1|max:0.9',
        ]);

        if (!$this->videoService->isAvailable()) {
            return response()->json([
                'engine' => 'client_wasm',
                'message' => 'Server FFmpeg binary is not available on this host; use in-browser FFmpeg.wasm analysis.',
            ], 200);
        }

        $absPath = Storage::disk('public')->path($media->file_path);
        if (!is_file($absPath)) {
            return response()->json(['message' => 'Uploaded media file is missing from storage.'], 404);
        }

        try {
            $meta = $this->videoService->probe($absPath);
            if (!$meta['has_video'] && $media->type === 'video') {
                return response()->json(['message' => 'File does not contain a valid video stream.'], 422);
            }

            $silences = $meta['has_audio']
                ? $this->videoService->detectSilences(
                    $absPath,
                    $meta['duration'],
                    (float) $request->input('silence_threshold_db', -35.0),
                    (float) $request->input('min_silence_duration', 0.6),
                    (float) $request->input('pad_before', 0.12),
                    (float) $request->input('pad_after', 0.15)
                )
                : ['silences' => [], 'speech_segments' => [['start' => 0.0, 'end' => $meta['duration']]]];

            $visual = $meta['has_video']
                ? $this->videoService->detectScenesAndBlackFrames(
                    $absPath,
                    (float) $request->input('scene_threshold', 0.30)
                )
                : ['scenes' => [], 'black_frames' => []];

            // Update media duration from real probe
            if ($meta['duration'] > 0) {
                $media->update(['duration' => $meta['duration']]);
            }

            $analysis = VideoAnalysis::updateOrCreate(
                ['media_file_id' => $media->id, 'user_id' => $request->user()->id],
                [
                    'duration' => $meta['duration'],
                    'width' => $meta['width'],
                    'height' => $meta['height'],
                    'fps' => $meta['fps'],
                    'video_codec' => $meta['video_codec'],
                    'audio_codec' => $meta['audio_codec'],
                    'bitrate' => $meta['bitrate'],
                    'scenes_json' => $visual['scenes'],
                    'silences_json' => $silences['silences'],
                    'black_frames_json' => $visual['black_frames'],
                    'speech_segments_json' => $silences['speech_segments'],
                    'status' => 'completed',
                    'error_message' => null,
                ]
            );

            return response()->json([
                'engine' => 'server_ffmpeg',
                'analysis' => $analysis,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Video analysis failed: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Generate a style-driven AI Edit Plan for one or more media clips.
     */
    public function generateEditPlan(Request $request)
    {
        $data = $request->validate([
            'media_ids' => 'required|array|min:1',
            'media_ids.*' => 'integer',
            'style' => 'nullable|string',
            'aspect_ratio' => 'nullable|string|in:16:9,9:16,1:1,4:5,4:3',
            'target_duration' => 'nullable|numeric|min:3|max:3600',
            'remove_silence' => 'nullable|boolean',
            'color_preset' => 'nullable|string',
            'transition' => 'nullable|string',
            'transition_duration' => 'nullable|numeric|min:0.1|max:1.5',
            'prompt' => 'nullable|string|max:2000',
        ]);

        $mediaFiles = MediaFile::whereIn('id', $data['media_ids'])
            ->where('user_id', $request->user()->id)
            ->get()
            ->keyBy('id');

        $clipsWithAnalysis = [];
        foreach ($data['media_ids'] as $mid) {
            $m = $mediaFiles->get($mid);
            if (!$m) {
                continue;
            }
            $analysis = VideoAnalysis::where('media_file_id', $m->id)->first();
            $clipsWithAnalysis[] = [
                'media_id' => $m->id,
                'name' => $m->name,
                'duration' => $analysis ? $analysis->duration : (float) $m->duration,
                'speech_segments' => $analysis ? ($analysis->speech_segments_json ?? []) : [],
                'scenes' => $analysis ? ($analysis->scenes_json ?? []) : [],
            ];
        }

        if (empty($clipsWithAnalysis)) {
            return response()->json(['message' => 'No valid media clips found.'], 404);
        }

        $plan = $this->planService->generatePlan($clipsWithAnalysis, $data);

        return response()->json(['edit_plan' => $plan]);
    }

    /**
     * Render final video MP4 via server FFmpeg and save ProjectExport record.
     */
    public function render(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'nullable|integer|exists:projects,id',
            'preset' => 'nullable|string|max:50',
            'aspect_ratio' => 'nullable|string|in:16:9,9:16,1:1,4:5,4:3',
            'width' => 'nullable|integer|min:240|max:3840',
            'height' => 'nullable|integer|min:240|max:3840',
            'focus_x' => 'nullable|numeric|min:0|max:1',
            'focus_y' => 'nullable|numeric|min:0|max:1',
            'color_preset' => 'nullable|string',
            'color_manual' => 'nullable|array',
            'transition' => 'nullable|string|in:cut,dissolve,fade,fadeblack,slideleft,slideright,zoomin',
            'transition_duration' => 'nullable|numeric|min:0.1|max:1.5',
            'segments' => 'required|array|min:1',
            'segments.*.media_id' => 'required|integer',
            'segments.*.start' => 'nullable|numeric|min:0',
            'segments.*.end' => 'nullable|numeric|min:0',
        ]);

        if (!$this->videoService->isAvailable()) {
            return response()->json([
                'engine' => 'client_wasm',
                'message' => 'Server FFmpeg is unavailable on this host; execute render in browser FFmpeg.wasm.',
            ], 200);
        }

        $mediaIds = collect($data['segments'])->pluck('media_id')->unique()->all();
        $mediaFiles = MediaFile::whereIn('id', $mediaIds)
            ->where('user_id', $request->user()->id)
            ->get()
            ->keyBy('id');

        $renderSegments = [];
        foreach ($data['segments'] as $seg) {
            $m = $mediaFiles->get($seg['media_id']);
            if (!$m) {
                return response()->json(['message' => "Media #{$seg['media_id']} not found."], 404);
            }
            $renderSegments[] = [
                'path' => Storage::disk('public')->path($m->file_path),
                'start' => $seg['start'] ?? 0,
                'end' => $seg['end'] ?? null,
            ];
        }

        $userId = $request->user()->id;
        $relOut = "exports/{$userId}/vedit_" . Str::random(16) . '.mp4';
        $absOut = Storage::disk('public')->path($relOut);

        $export = ProjectExport::create([
            'project_id' => $data['project_id'] ?? null,
            'user_id' => $userId,
            'preset' => $data['preset'] ?? 'custom',
            'aspect_ratio' => $data['aspect_ratio'] ?? '16:9',
            'edit_plan_json' => $data,
            'status' => 'processing',
            'progress_percent' => 15,
            'current_stage' => 'Rendering video with FFmpeg',
        ]);

        try {
            $result = $this->videoService->renderEdit([
                'segments' => $renderSegments,
                'output_path' => $absOut,
                'aspect_ratio' => $data['aspect_ratio'] ?? '16:9',
                'width' => $data['width'] ?? null,
                'height' => $data['height'] ?? null,
                'focus_x' => $data['focus_x'] ?? 0.5,
                'focus_y' => $data['focus_y'] ?? 0.5,
                'color_preset' => $data['color_preset'] ?? 'natural',
                'color_manual' => $data['color_manual'] ?? [],
                'transition' => $data['transition'] ?? 'cut',
                'transition_duration' => $data['transition_duration'] ?? 0.4,
            ]);

            $export->update([
                'file_path' => $relOut,
                'file_size' => $result['file_size'],
                'duration' => $result['duration'],
                'width' => $result['width'],
                'height' => $result['height'],
                'status' => 'completed',
                'progress_percent' => 100,
                'current_stage' => 'Completed',
            ]);

            return response()->json([
                'export' => $export,
                'download_url' => Storage::disk('public')->url($relOut),
            ], 201);
        } catch (\Throwable $e) {
            $export->update([
                'status' => 'failed',
                'current_stage' => 'Failed',
                'error_message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Render failed: ' . $e->getMessage(),
                'export' => $export,
            ], 500);
        }
    }

    public function exports(Request $request)
    {
        $exports = ProjectExport::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($e) {
                $arr = $e->toArray();
                $arr['download_url'] = $e->file_path ? url("/export-stream/{$e->id}") : null;
                return $arr;
            });

        return response()->json($exports);
    }

    /**
     * Create a tracked export job (validates settings, reserves credits if chargeable).
     */
    public function createExportJob(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'nullable|integer|exists:projects,id',
            'export_name' => 'required|string|max:120',
            'aspect_ratio' => 'nullable|string|max:20',
            'width' => 'nullable|integer|min:240|max:3840',
            'height' => 'nullable|integer|min:240|max:3840',
            'settings' => 'nullable|array',
            'edit_job_id' => 'nullable|integer|exists:edit_jobs,id',
        ]);

        $export = ProjectExport::create([
            'project_id' => $data['project_id'] ?? null,
            'user_id' => $request->user()->id,
            'edit_job_id' => $data['edit_job_id'] ?? null,
            'preset' => $data['export_name'],
            'aspect_ratio' => $data['aspect_ratio'] ?? '16:9',
            'width' => $data['width'] ?? 1920,
            'height' => $data['height'] ?? 1080,
            'edit_plan_json' => $data['settings'] ?? [],
            'status' => 'processing',
            'progress_percent' => 5,
            'current_stage' => 'Preparing project',
        ]);

        return response()->json(['export' => $export], 201);
    }

    /**
     * Mark an export job completed and optionally upload the exported video to Vedit Cloud.
     */
    public function completeExportJob(Request $request, $id)
    {
        $export = ProjectExport::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $request->validate([
            'file_size' => 'nullable|integer|min:0',
            'duration' => 'nullable|numeric|min:0',
            'width' => 'nullable|integer|min:0',
            'height' => 'nullable|integer|min:0',
            'file' => 'nullable|file|max:65536', // up to 64MB cloud sync
        ]);

        $updates = [
            'status' => 'completed',
            'progress_percent' => 100,
            'current_stage' => 'Completed',
            'file_size' => (int) $request->input('file_size', $export->file_size),
            'duration' => (float) $request->input('duration', $export->duration),
            'width' => (int) $request->input('width', $export->width),
            'height' => (int) $request->input('height', $export->height),
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'mp4');
            if (!in_array($ext, ['mp4', 'mov', 'webm'], true)) {
                $ext = 'mp4';
            }
            $rel = "exports/{$request->user()->id}/cloud_" . Str::random(14) . ".{$ext}";
            $file->storeAs("exports/{$request->user()->id}", basename($rel), 'public');
            $updates['file_path'] = $rel;
            $updates['file_size'] = $file->getSize();
        }

        $export->update($updates);

        return response()->json([
            'export' => $export,
            'download_url' => $export->file_path ? url("/export-stream/{$export->id}") : null,
        ]);
    }

    /**
     * Dispatch a background multi-video rendering job (Redis/Database queue worker).
     */
    public function dispatchRenderJob(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'nullable|integer|exists:projects,id',
            'export_name' => 'required|string|max:120',
            'aspect_ratio' => 'nullable|string|max:20',
            'width' => 'nullable|integer|min:240|max:3840',
            'height' => 'nullable|integer|min:240|max:3840',
            'edit_job_id' => 'nullable|integer|exists:edit_jobs,id',
            'edit_plan' => 'required|array',
            'edit_plan.segments' => 'required|array|min:1',
        ]);

        $export = ProjectExport::create([
            'project_id' => $data['project_id'] ?? null,
            'user_id' => $request->user()->id,
            'edit_job_id' => $data['edit_job_id'] ?? null,
            'preset' => $data['export_name'],
            'aspect_ratio' => $data['aspect_ratio'] ?? '16:9',
            'width' => $data['width'] ?? 1920,
            'height' => $data['height'] ?? 1080,
            'edit_plan_json' => $data['edit_plan'],
            'status' => 'pending',
            'progress_percent' => 0,
            'current_stage' => 'Queued for background render worker',
        ]);

        $external = app(\App\Services\ExternalRenderService::class);
        if ($external->isConfigured()) {
            try {
                $workerResp = $external->dispatchJob($export, $data['edit_plan']['segments'], $data['edit_plan']);
                $export->update(['status' => 'processing', 'progress_percent' => 5, 'current_stage' => 'Dispatched to external FFmpeg worker']);
                return response()->json([
                    'engine' => 'external_worker',
                    'export' => $export,
                    'worker' => $workerResp,
                    'status_url' => url("/api/studio/exports/{$export->id}/status"),
                ], 202);
            } catch (\Throwable $e) {
                $export->update(['status' => 'failed', 'current_stage' => 'Worker unavailable', 'error_message' => $e->getMessage()]);
                return response()->json([
                    'message' => 'External rendering service is currently unavailable. Please retry shortly.',
                    'error' => $e->getMessage(),
                    'export' => $export,
                ], 503);
            }
        }

        \App\Jobs\RenderProjectExportJob::dispatch($export->id);

        return response()->json([
            'engine' => 'local_queue',
            'export' => $export,
            'status_url' => url("/api/studio/exports/{$export->id}/status"),
        ], 202);
    }

    /**
     * Authenticated polling endpoint for real-time background render progress.
     */
    public function exportStatus(Request $request, $id)
    {
        $export = ProjectExport::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return response()->json([
            'export' => $export,
            'download_url' => $export->file_path ? url("/export-stream/{$export->id}") : null,
        ]);
    }

    /**
     * Cancel an active export job cleanly.
     */
    public function cancelExportJob(Request $request, $id)
    {
        $export = ProjectExport::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $export->update([
            'status' => 'cancelled',
            'current_stage' => 'Cancelled by user',
            'error_message' => 'Export cancelled before completion.',
        ]);

        return response()->json(['export' => $export]);
    }
}
