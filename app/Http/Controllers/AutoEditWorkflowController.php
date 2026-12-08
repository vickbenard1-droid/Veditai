<?php

namespace App\Http\Controllers;

use App\Models\CreditLedger;
use App\Models\EditJob;
use App\Models\MediaFile;
use App\Models\Project;
use App\Models\ProjectExport;
use App\Models\User;
use App\Models\VideoAnalysis;
use App\Services\AiEditPlanService;
use App\Services\AudioProcessingService;
use App\Services\CrmAutomationService;
use App\Services\SocialPublishingService;
use App\Services\SubtitleService;
use App\Services\VideoProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AutoEditWorkflowController extends Controller
{
    public function __construct(
        protected VideoProcessingService $videoService,
        protected AiEditPlanService $planService,
        protected SubtitleService $subtitleService,
        protected AudioProcessingService $audioService,
        protected SocialPublishingService $socialService
    ) {}

    /**
     * Configurable credit weights per processing category.
     */
    public static function creditPricing(): array
    {
        return [
            'analysis' => 0,       // Included with edit
            'auto_edit' => (int) config('vedit.credits_per_edit', 3), // Base AI Auto-Edit & Render (3 credits)
            'transcription' => 1,  // Whisper Speech-to-Text + Subtitles
            'audio_enhance' => 0,  // Included with edit
            'social_pack' => 0,    // Included with edit
        ];
    }

    /**
     * Estimate credit cost before starting the unified Auto-Edit workflow.
     */
    public function estimate(Request $request)
    {
        $rates = self::creditPricing();
        $breakdown = [
            'auto_edit_and_render' => $rates['auto_edit'],
            'transcription_and_subtitles' => $request->boolean('generate_subtitles', false) ? $rates['transcription'] : 0,
            'audio_enhancement' => $rates['audio_enhance'],
            'social_formatting' => $rates['social_pack'],
        ];
        $total = array_sum($breakdown);
        $balance = $request->user()->creditBalance();

        return response()->json([
            'estimated_credits' => $total,
            'breakdown' => $breakdown,
            'current_balance' => $balance,
            'sufficient_credits' => $balance >= $total,
        ]);
    }

    /**
     * Return persisted AI processing status for a user's EditJob (supports leave & return).
     */
    public function status(Request $request, int $jobId)
    {
        $job = EditJob::where('id', $jobId)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$job) {
            return response()->json(['message' => 'Edit job not found.'], 404);
        }

        return response()->json([
            'job_id' => $job->id,
            'request_id' => $job->request_id,
            'project_id' => $job->project_id,
            'status' => $job->status,
            'stage' => $job->stage,
            'stage_message' => $job->stage_message,
            'credits_charged' => $job->credits_charged,
            'refunded' => $job->refunded,
            'edit_plan' => $job->edit_plan,
            'updated_at' => $job->updated_at,
        ]);
    }

    /**
     * Unified 15-Step AI Auto-Edit Pipeline connecting Modules 1–4.
     */
    public function run(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'nullable|integer|exists:projects,id',
            'media_ids' => 'required|array|min:1',
            'media_ids.*' => 'integer',
            'style' => 'nullable|string',
            'target_duration' => 'nullable|numeric|min:3|max:3600',
            'remove_silence' => 'nullable|boolean',
            'color_preset' => 'nullable|string',
            'generate_subtitles' => 'nullable|boolean',
            'subtitle_preset' => 'nullable|string',
            'enhance_audio' => 'nullable|boolean',
            'music_media_id' => 'nullable|integer',
            'platform' => 'nullable|string',
            'aspect_ratio' => 'nullable|string|in:16:9,9:16,1:1,4:5,4:3',
            'focus_x' => 'nullable|numeric|min:0|max:1',
            'focus_y' => 'nullable|numeric|min:0|max:1',
            'prompt' => 'nullable|string|max:2000',
            'request_id' => 'nullable|string|max:100',
            'idempotency_key' => 'nullable|string|max:100',
        ]);

        $reqId = isset($data['request_id']) && trim($data['request_id']) !== '' ? trim($data['request_id']) : null;
        $idempKey = isset($data['idempotency_key']) && trim($data['idempotency_key']) !== '' ? trim($data['idempotency_key']) : null;
        if ($reqId !== null && $idempKey !== null && $reqId !== $idempKey) {
            return response()->json([
                'message' => 'Conflicting request_id and idempotency_key values supplied.',
                'errors' => [
                    'request_id' => ['request_id and idempotency_key must match when both are provided.'],
                ],
            ], 422);
        }
        $normalizedRequestId = $reqId ?? $idempKey;

        $user = $request->user();

        if (!empty($data['project_id'])) {
            $ownsProject = Project::where('id', $data['project_id'])
                ->where('user_id', $user->id)
                ->exists();
            if (!$ownsProject) {
                return response()->json([
                    'message' => 'Forbidden: You do not own the specified project.',
                ], 403);
            }
        }

        $rates = self::creditPricing();
        $cost = $rates['auto_edit'] + (!empty($data['generate_subtitles']) ? $rates['transcription'] : 0);

        // Atomic credit deduction with exact-job idempotency protection
        $idempRef = $normalizedRequestId !== null ? 'autoedit_' . $normalizedRequestId : null;
        $txResult = DB::transaction(function () use ($user, $cost, $normalizedRequestId, $idempRef, $data) {
            User::whereKey($user->id)->lockForUpdate()->first();

            if ($normalizedRequestId !== null) {
                $existingJob = EditJob::where('user_id', $user->id)
                    ->where('request_id', $normalizedRequestId)
                    ->first();
                if ($existingJob) {
                    return ['job' => $existingJob, 'duplicate' => true];
                }
            }

            if ($user->creditBalance() < $cost) {
                return ['job' => null, 'duplicate' => false];
            }

            $job = EditJob::create([
                'user_id' => $user->id,
                'project_id' => $data['project_id'] ?? null,
                'request_id' => $normalizedRequestId,
                'stage' => 'queued',
                'stage_message' => 'Starting AI edit workflow',
                'credits_charged' => $cost,
            ]);

            CreditLedger::create([
                'user_id' => $user->id,
                'delta' => -$cost,
                'reason' => 'auto_edit_workflow',
                'reference' => $idempRef ?: (string) $job->id,
            ]);

            return ['job' => $job, 'duplicate' => false];
        });

        $job = $txResult['job'];

        if (!$job) {
            return response()->json([
                'message' => "Insufficient credits. This workflow requires {$cost} credit(s).",
                'required_credits' => $cost,
                'current_balance' => $user->creditBalance(),
            ], 402);
        }

        if ($txResult['duplicate']) {
            return response()->json([
                'duplicate' => true,
                'job_id' => $job->id,
                'request_id' => $job->request_id,
                'status' => $job->status,
                'stage' => $job->stage,
                'stage_message' => $job->stage_message,
                'project_id' => $job->project_id,
                'edit_plan' => $job->edit_plan,
                'credits_remaining' => $user->creditBalance(),
            ]);
        }

        // Fire non-blocking CRM automations (first_edit & low_credits)
        try {
            $autoSvc = app(CrmAutomationService::class);
            if (EditJob::where('user_id', $user->id)->count() === 1) {
                $autoSvc->trigger('first_edit', $user);
            }
            $remBalance = $user->creditBalance();
            if ($remBalance <= 1) {
                $autoSvc->trigger('low_credits', $user, ['credits' => $remBalance]);
            }
        } catch (\Throwable $e) {}

        if (!$this->videoService->isAvailable()) {
            // On shared hosts without native FFmpeg, return the orchestrated plan + job_id for browser FFmpeg.wasm
            $mediaFiles = MediaFile::whereIn('id', $data['media_ids'])->where('user_id', $user->id)->get();
            $clips = $mediaFiles->map(fn($m) => [
                'media_id' => $m->id,
                'name' => $m->name,
                'duration' => (float) $m->duration,
                'speech_segments' => [],
                'scenes' => [],
            ])->all();

            $platform = $data['platform'] ?? 'instagram_reels';
            $platPresets = SocialPublishingService::platformPresets();
            $platCfg = $platPresets[$platform] ?? $platPresets['instagram_reels'];

            $plan = $this->planService->generatePlan($clips, [
                'style' => $data['style'] ?? 'social_media',
                'aspect_ratio' => $data['aspect_ratio'] ?? $platCfg['aspect_ratio'],
                'target_duration' => $data['target_duration'] ?? null,
                'remove_silence' => $data['remove_silence'] ?? true,
                'color_preset' => $data['color_preset'] ?? null,
                'prompt' => $data['prompt'] ?? '',
            ]);
            $pack = $this->socialService->generatePublishingPack([
                'platform' => $platform,
                'topic' => ($data['prompt'] ?? '') ?: ($mediaFiles->first()->name ?? 'Vedit AI Video'),
            ]);

            $job->update([
                'stage' => 'completed',
                'stage_message' => 'AI edit plan generated',
                'edit_plan' => $plan,
                'agent_finished' => true,
            ]);
            $job->close('done');

            return response()->json([
                'engine' => 'client_wasm',
                'job_id' => $job->id,
                'request_id' => $job->request_id,
                'status' => $job->status,
                'project_id' => $job->project_id,
                'credits_remaining' => $user->creditBalance(),
                'edit_plan' => $plan,
                'publishing_pack' => $pack,
            ]);
        }

        $stages = [];
        $tmpFiles = [];
        $userId = $user->id;
        $platform = $data['platform'] ?? 'instagram_reels';
        $platPresets = SocialPublishingService::platformPresets();
        $platCfg = $platPresets[$platform] ?? $platPresets['instagram_reels'];
        $aspectRatio = $data['aspect_ratio'] ?? $platCfg['aspect_ratio'];

        $export = ProjectExport::create([
            'project_id' => $data['project_id'] ?? null,
            'user_id' => $userId,
            'edit_job_id' => $job->id,
            'preset' => $platform,
            'aspect_ratio' => $aspectRatio,
            'status' => 'processing',
            'progress_percent' => 10,
            'current_stage' => 'Analyzing raw video footage',
        ]);

        try {
            // Stage 1: Analyze all uploaded clips
            $mediaFiles = MediaFile::whereIn('id', $data['media_ids'])->where('user_id', $userId)->get()->keyBy('id');
            $clipsWithAnalysis = [];
            foreach ($data['media_ids'] as $mid) {
                $m = $mediaFiles->get($mid);
                if (!$m) {
                    continue;
                }
                $absPath = Storage::disk('public')->path($m->file_path);
                $meta = $this->videoService->probe($absPath);
                $sil = $meta['has_audio'] ? $this->videoService->detectSilences($absPath, $meta['duration']) : ['silences' => [], 'speech_segments' => []];
                $vis = $this->videoService->detectScenesAndBlackFrames($absPath);

                VideoAnalysis::updateOrCreate(
                    ['media_file_id' => $m->id, 'user_id' => $userId],
                    [
                        'duration' => $meta['duration'],
                        'width' => $meta['width'],
                        'height' => $meta['height'],
                        'fps' => $meta['fps'],
                        'video_codec' => $meta['video_codec'],
                        'audio_codec' => $meta['audio_codec'],
                        'bitrate' => $meta['bitrate'],
                        'scenes_json' => $vis['scenes'],
                        'silences_json' => $sil['silences'],
                        'black_frames_json' => $vis['black_frames'],
                        'speech_segments_json' => $sil['speech_segments'],
                        'status' => 'completed',
                    ]
                );

                $clipsWithAnalysis[] = [
                    'media_id' => $m->id,
                    'path' => $absPath,
                    'name' => $m->name,
                    'duration' => $meta['duration'],
                    'speech_segments' => $sil['speech_segments'],
                    'scenes' => $vis['scenes'],
                ];
            }
            $stages[] = ['stage' => 'analysis', 'status' => 'completed', 'clips_analyzed' => count($clipsWithAnalysis)];

            // Stage 2: Generate AI Edit Plan
            $export->update(['progress_percent' => 30, 'current_stage' => 'Compiling AI Edit Plan']);
            $plan = $this->planService->generatePlan($clipsWithAnalysis, [
                'style' => $data['style'] ?? 'social_media',
                'aspect_ratio' => $aspectRatio,
                'target_duration' => $data['target_duration'] ?? null,
                'remove_silence' => $data['remove_silence'] ?? true,
                'color_preset' => $data['color_preset'] ?? null,
                'prompt' => $data['prompt'] ?? '',
            ]);
            $stages[] = ['stage' => 'edit_plan', 'status' => 'completed', 'segments' => count($plan['segments'])];

            // Stage 3: Render Video (Silence Removal + Color Grading + Transitions + Platform Reframing)
            $export->update(['progress_percent' => 55, 'current_stage' => 'Rendering video, color grading & reframing']);
            $clipMap = collect($clipsWithAnalysis)->keyBy('media_id');
            $renderSegs = array_map(fn($s) => [
                'path' => $clipMap[$s['media_id']]['path'],
                'start' => $s['start'],
                'end' => $s['end'],
            ], $plan['segments']);

            $slug = Str::random(14);
            $stage3Out = storage_path("app/tmp/stage3_{$slug}.mp4");
            $tmpFiles[] = $stage3Out;

            $rendered = $this->videoService->renderEdit([
                'segments' => $renderSegs,
                'output_path' => $stage3Out,
                'aspect_ratio' => $aspectRatio,
                'width' => $platCfg['width'],
                'height' => $platCfg['height'],
                'focus_x' => $data['focus_x'] ?? 0.5,
                'focus_y' => $data['focus_y'] ?? 0.5,
                'color_preset' => $plan['color_preset'],
                'transition' => $plan['transition'],
                'transition_duration' => $plan['transition_duration'],
                'fps' => $platCfg['fps'],
            ]);
            $currentVideo = $rendered['output_path'];
            $stages[] = ['stage' => 'video_render', 'status' => 'completed', 'duration' => $rendered['duration']];

            // Stage 4: Audio Studio (Noise Reduction + Voice Enhancement + Optional Music Auto-Ducking)
            if (!empty($data['enhance_audio']) || !empty($data['music_media_id'])) {
                $export->update(['progress_percent' => 75, 'current_stage' => 'Enhancing audio & mixing']);
                $musicCfg = null;
                if (!empty($data['music_media_id'])) {
                    $musicMedia = MediaFile::where('id', $data['music_media_id'])->where('user_id', $userId)->first();
                    if ($musicMedia) {
                        $musicCfg = [
                            'path' => Storage::disk('public')->path($musicMedia->file_path),
                            'volume' => 0.25,
                            'fade_in' => 1.0,
                            'fade_out' => 1.2,
                            'auto_duck' => true,
                        ];
                    }
                }
                $stage4Out = storage_path("app/tmp/stage4_{$slug}.mp4");
                $tmpFiles[] = $stage4Out;
                $mixed = $this->audioService->mixAudioOntoVideo([
                    'video_path' => $currentVideo,
                    'output_path' => $stage4Out,
                    'noise_reduction' => true,
                    'voice_enhance' => true,
                    'music' => $musicCfg,
                ]);
                $currentVideo = $mixed['output_path'];
                $stages[] = ['stage' => 'audio_studio', 'status' => 'completed'];
            }

            // Stage 5: Finalize output + Thumbnail + Publishing Pack
            $export->update(['progress_percent' => 90, 'current_stage' => 'Finalizing export & publishing pack']);
            $finalRel = "exports/{$userId}/autoedit_{$slug}.mp4";
            $finalAbs = Storage::disk('public')->path($finalRel);
            @mkdir(dirname($finalAbs), 0775, true);
            copy($currentVideo, $finalAbs);

            $thumbRel = "exports/{$userId}/autoedit_{$slug}.jpg";
            $this->socialService->extractThumbnail($finalAbs, Storage::disk('public')->path($thumbRel), min(1.0, $rendered['duration'] * 0.25));

            $pack = $this->socialService->generatePublishingPack([
                'platform' => $platform,
                'topic' => ($data['prompt'] ?? '') ?: ($clipsWithAnalysis[0]['name'] ?? 'Vedit AI Video'),
            ]);

            $finalMeta = $this->videoService->probe($finalAbs);
            $export->update([
                'file_path' => $finalRel,
                'file_size' => filesize($finalAbs),
                'duration' => $finalMeta['duration'],
                'width' => $finalMeta['width'],
                'height' => $finalMeta['height'],
                'edit_plan_json' => $plan,
                'publishing_meta_json' => $pack,
                'status' => 'completed',
                'progress_percent' => 100,
                'current_stage' => 'Completed',
            ]);
            $job->update([
                'stage' => 'completed',
                'stage_message' => 'Completed',
                'edit_plan' => $plan,
                'agent_finished' => true,
            ]);
            $job->close('done');
            $stages[] = ['stage' => 'export_and_publish_pack', 'status' => 'completed'];

            return response()->json([
                'engine' => 'server_ffmpeg',
                'export' => $export,
                'stages' => $stages,
                'download_url' => Storage::disk('public')->url($finalRel),
                'thumbnail_url' => Storage::disk('public')->url($thumbRel),
                'publishing_pack' => $pack,
                'credits_remaining' => $user->creditBalance(),
            ], 201);
        } catch (\Throwable $e) {
            $export->update(['status' => 'failed', 'current_stage' => 'Failed', 'error_message' => $e->getMessage()]);
            $job->close('failed', $e->getMessage());
            return response()->json([
                'message' => 'Auto-Edit workflow failed (credits refunded): ' . $e->getMessage(),
                'credits_remaining' => $user->creditBalance(),
            ], 500);
        } finally {
            foreach ($tmpFiles as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
    }
}
