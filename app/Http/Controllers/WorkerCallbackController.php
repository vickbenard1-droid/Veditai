<?php

namespace App\Http\Controllers;

use App\Models\EditJob;
use App\Models\MediaFile;
use App\Models\ProjectExport;
use App\Services\ExternalRenderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WorkerCallbackController extends Controller
{
    public function __construct(protected ExternalRenderService $externalRender) {}

    /**
     * Short-lived signed media download for the external render worker (no arbitrary file access).
     */
    public function downloadSignedMedia(Request $request, int $id)
    {
        if (!$request->hasValidSignature()) {
            return response()->json(['message' => 'Invalid or expired signed media URL.'], 403);
        }

        $media = MediaFile::findOrFail($id);
        $disk = Storage::disk('public');
        if (!$disk->exists($media->file_path)) {
            return response()->json(['message' => 'Media file not found.'], 404);
        }

        return response()->file($disk->path($media->file_path), [
            'Content-Type' => $media->mime_type ?: 'video/mp4',
        ]);
    }

    /**
     * HMAC-signed real-time progress callback from external Ubuntu render worker.
     */
    public function progress(Request $request, int $id)
    {
        if (!$this->externalRender->verifyIncomingRequest($request)) {
            return response()->json(['message' => 'Unauthorized worker signature.'], 401);
        }

        $export = ProjectExport::findOrFail($id);
        if (in_array($export->status, ['completed', 'cancelled'], true)) {
            return response()->json(['ok' => true, 'status' => $export->status]);
        }

        $pct = max(0, min(99, (int) $request->input('progress_percent', $export->progress_percent)));
        $stage = mb_substr((string) $request->input('current_stage', $export->current_stage), 0, 100);

        $export->update([
            'status' => 'rendering',
            'progress_percent' => $pct,
            'current_stage' => $stage,
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * HMAC-signed completion callback receiving the rendered MP4 from the external worker.
     * Note: for multipart uploads, HMAC is computed over "{export_id}:{file_size}:{duration}".
     */
    public function complete(Request $request, int $id)
    {
        $export = ProjectExport::findOrFail($id);
        $fileSize = (string) $request->input('file_size', '0');
        $duration = (string) $request->input('duration', '0');
        $sigBody = "{$id}:{$fileSize}:{$duration}";

        if (!$this->externalRender->verifyIncomingRequest($request, $sigBody)) {
            return response()->json(['message' => 'Unauthorized worker signature.'], 401);
        }

        if ($export->status === 'completed') {
            return response()->json(['ok' => true, 'already_completed' => true]);
        }

        $request->validate([
            'file' => 'required|file|max:2097152', // up to 2GB
            'width' => 'nullable|integer',
            'height' => 'nullable|integer',
            'duration' => 'nullable|numeric',
        ]);

        $file = $request->file('file');
        $rel = "exports/{$export->user_id}/worker_" . Str::random(14) . '.mp4';
        $file->storeAs("exports/{$export->user_id}", basename($rel), 'public');

        $export->update([
            'file_path' => $rel,
            'file_size' => $file->getSize(),
            'duration' => (float) $request->input('duration', $export->duration),
            'width' => (int) $request->input('width', $export->width),
            'height' => (int) $request->input('height', $export->height),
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

        return response()->json([
            'ok' => true,
            'download_url' => url("/export-stream/{$export->id}"),
        ]);
    }

    /**
     * HMAC-signed failure callback from external worker (triggers automatic credit refund).
     */
    public function fail(Request $request, int $id)
    {
        if (!$this->externalRender->verifyIncomingRequest($request)) {
            return response()->json(['message' => 'Unauthorized worker signature.'], 401);
        }

        $export = ProjectExport::findOrFail($id);
        $err = mb_substr((string) $request->input('error', 'External render worker failed.'), 0, 500);

        $export->update([
            'status' => 'failed',
            'current_stage' => 'Failed',
            'error_message' => $err,
        ]);

        if ($export->edit_job_id) {
            $editJob = EditJob::find($export->edit_job_id);
            if ($editJob) {
                $editJob->close('failed', $err);
            }
        }

        return response()->json(['ok' => true]);
    }
}
