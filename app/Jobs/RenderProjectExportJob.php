<?php

namespace App\Jobs;

use App\Models\EditJob;
use App\Models\MediaFile;
use App\Models\ProjectExport;
use App\Services\AudioProcessingService;
use App\Services\SocialPublishingService;
use App\Services\SubtitleService;
use App\Services\VideoProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RenderProjectExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 900;

    public function __construct(public int $projectExportId) {}

    public function handle(
        VideoProcessingService $videoService,
        AudioProcessingService $audioService,
        SubtitleService $subtitleService,
        SocialPublishingService $socialService
    ): void {
        $export = ProjectExport::find($this->projectExportId);
        if (!$export || $export->status === 'cancelled') {
            return;
        }

        $plan = (array) ($export->edit_plan_json ?? []);
        $segments = (array) ($plan['segments'] ?? []);
        if (empty($segments)) {
            $this->failExport($export, 'No timeline segments provided for rendering.');
            return;
        }

        $tmpFiles = [];
        $slug = Str::random(14);
        $userId = $export->user_id;

        try {
            $export->update(['status' => 'processing', 'progress_percent' => 10, 'current_stage' => 'Loading media files']);

            $mediaIds = collect($segments)->pluck('media_id')->filter()->unique()->all();
            $mediaMap = MediaFile::whereIn('id', $mediaIds)->where('user_id', $userId)->get()->keyBy('id');

            $renderSegments = [];
            foreach ($segments as $seg) {
                $path = $seg['path'] ?? null;
                if (!$path && !empty($seg['media_id'])) {
                    $m = $mediaMap->get($seg['media_id']);
                    if (!$m) {
                        throw new \RuntimeException("Referenced media #{$seg['media_id']} not found.");
                    }
                    $path = Storage::disk('public')->path($m->file_path);
                }
                if (!$path || !is_file($path)) {
                    throw new \RuntimeException("Source video file missing on disk.");
                }
                $renderSegments[] = [
                    'path' => $path,
                    'start' => (float) ($seg['start'] ?? 0),
                    'end' => isset($seg['end']) ? (float) $seg['end'] : null,
                ];
            }

            if ($this->isCancelled($export)) {
                return;
            }

            // Stage 1: Multi-clip Video Render (Trim, Silence Removal, Color Grading, Transitions, Aspect Ratio)
            $export->update(['status' => 'rendering', 'progress_percent' => 35, 'current_stage' => 'Rendering video clips, transitions & colour grading']);
            $stage1Out = storage_path("app/tmp/job_v_{$slug}.mp4");
            $tmpFiles[] = $stage1Out;

            $vRes = $videoService->renderEdit([
                'segments' => $renderSegments,
                'output_path' => $stage1Out,
                'aspect_ratio' => $export->aspect_ratio ?: '16:9',
                'width' => $export->width ?: null,
                'height' => $export->height ?: null,
                'focus_x' => (float) ($plan['focus_x'] ?? 0.5),
                'focus_y' => (float) ($plan['focus_y'] ?? 0.5),
                'color_preset' => $plan['color_preset'] ?? 'natural',
                'color_manual' => (array) ($plan['color_manual'] ?? []),
                'transition' => $plan['transition'] ?? 'cut',
                'transition_duration' => (float) ($plan['transition_duration'] ?? 0.4),
                'fps' => (int) ($plan['fps'] ?? 30),
            ]);
            $currentVideo = $vRes['output_path'];

            if ($this->isCancelled($export)) {
                return;
            }

            // Stage 2: Audio Studio (Noise Reduction + Voice Enhancement + Background Music Auto-Ducking)
            if (!empty($plan['enhance_audio']) || !empty($plan['music'])) {
                $export->update(['progress_percent' => 65, 'current_stage' => 'Mixing audio & applying voice enhancement']);
                $stage2Out = storage_path("app/tmp/job_a_{$slug}.mp4");
                $tmpFiles[] = $stage2Out;
                $aRes = $audioService->mixAudioOntoVideo([
                    'video_path' => $currentVideo,
                    'output_path' => $stage2Out,
                    'noise_reduction' => (bool) ($plan['noise_reduction'] ?? true),
                    'voice_enhance' => (bool) ($plan['voice_enhance'] ?? true),
                    'music' => $plan['music'] ?? null,
                    'sfx' => (array) ($plan['sfx'] ?? []),
                ]);
                $currentVideo = $aRes['output_path'];
            }

            if ($this->isCancelled($export)) {
                return;
            }

            // Stage 3: Burn-in Subtitles (if subtitle segments provided)
            if (!empty($plan['subtitle_segments'])) {
                $export->update(['progress_percent' => 82, 'current_stage' => 'Rendering & burning subtitles']);
                $assPath = storage_path("app/tmp/job_sub_{$slug}.ass");
                $tmpFiles[] = $assPath;
                $assContent = $subtitleService->generateAss(
                    (array) $plan['subtitle_segments'],
                    (string) ($plan['subtitle_preset'] ?? 'bold_social'),
                    (array) ($plan['subtitle_style'] ?? []),
                    (array) ($plan['speakers'] ?? []),
                    $vRes['width'],
                    $vRes['height']
                );
                file_put_contents($assPath, $assContent);

                $stage3Out = storage_path("app/tmp/job_s_{$slug}.mp4");
                $tmpFiles[] = $stage3Out;
                $sRes = $subtitleService->burnSubtitles($currentVideo, $assPath, $stage3Out);
                $currentVideo = $sRes['output_path'];
            }

            // Stage 4: Finalize & Move to Public Storage
            $export->update(['status' => 'finalizing', 'progress_percent' => 94, 'current_stage' => 'Finalizing export & generating thumbnail']);
            $finalRel = "exports/{$userId}/render_{$slug}.mp4";
            $finalAbs = Storage::disk('public')->path($finalRel);
            @mkdir(dirname($finalAbs), 0775, true);
            copy($currentVideo, $finalAbs);

            $thumbRel = "exports/{$userId}/render_{$slug}.jpg";
            $socialService->extractThumbnail($finalAbs, Storage::disk('public')->path($thumbRel), min(1.0, $vRes['duration'] * 0.25));

            $finalMeta = $videoService->probe($finalAbs);
            $export->update([
                'file_path' => $finalRel,
                'file_size' => filesize($finalAbs),
                'duration' => $finalMeta['duration'],
                'width' => $finalMeta['width'],
                'height' => $finalMeta['height'],
                'status' => 'completed',
                'progress_percent' => 100,
                'current_stage' => 'Completed',
            ]);

            if ($export->edit_job_id) {
                $editJob = EditJob::find($export->edit_job_id);
                if ($editJob) {
                    $editJob->update(['agent_finished' => true]);
                    $editJob->close('done');
                }
            }
        } catch (\Throwable $e) {
            $this->failExport($export, $e->getMessage());
            throw $e;
        } finally {
            foreach ($tmpFiles as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
    }

    protected function isCancelled(ProjectExport $export): bool
    {
        $export->refresh();
        return $export->status === 'cancelled';
    }

    protected function failExport(ProjectExport $export, string $message): void
    {
        $export->update([
            'status' => 'failed',
            'current_stage' => 'Failed',
            'error_message' => mb_substr($message, 0, 500),
        ]);
        if ($export->edit_job_id) {
            $editJob = EditJob::find($export->edit_job_id);
            if ($editJob) {
                $editJob->close('failed', $message);
            }
        }
    }
}
