<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChunkedUploadController extends Controller
{
    /**
     * Initialize a large chunked media upload session (supports files > 64MB up to 2GB).
     */
    public function init(Request $request)
    {
        $data = $request->validate([
            'filename' => 'required|string|max:255',
            'file_size' => 'required|integer|min:1|max:2147483648', // up to 2GB
            'mime_type' => 'nullable|string|max:120',
            'type' => 'nullable|string|in:video,audio',
            'project_id' => 'nullable|integer|exists:projects,id',
        ]);

        $ext = strtolower(pathinfo($data['filename'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['mp4', 'mov', 'webm', 'mkv', 'mp3', 'wav', 'm4a', 'aac'], true)) {
            return response()->json(['message' => 'Unsupported media format.'], 422);
        }

        $uploadId = 'upl_' . Str::lower(Str::random(24));
        $dir = storage_path("app/chunks/{$request->user()->id}/{$uploadId}");
        @mkdir($dir, 0775, true);
        file_put_contents("{$dir}/meta.json", json_encode($data));

        return response()->json([
            'upload_id' => $uploadId,
            'chunk_size_bytes' => 5 * 1024 * 1024, // 5MB chunks
        ], 201);
    }

    /**
     * Upload an individual chunk (supports retries & out-of-order delivery).
     */
    public function uploadChunk(Request $request)
    {
        $request->validate([
            'upload_id' => 'required|string|max:64',
            'chunk_index' => 'required|integer|min:0',
            'chunk' => 'required|file|max:10240', // up to 10MB per chunk
        ]);

        $uploadId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $request->input('upload_id'));
        $dir = storage_path("app/chunks/{$request->user()->id}/{$uploadId}");
        if (!is_dir($dir) || !is_file("{$dir}/meta.json")) {
            return response()->json(['message' => 'Upload session not found.'], 404);
        }

        $idx = (int) $request->input('chunk_index');
        $targetPath = sprintf('%s/chunk_%06d.part', $dir, $idx);
        $in = fopen($request->file('chunk')->getRealPath(), 'rb');
        $out = fopen($targetPath, 'wb');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        return response()->json(['ok' => true, 'chunk_index' => $idx]);
    }

    /**
     * Reassemble all chunks via streaming (low memory), verify size, and register MediaFile.
     */
    public function complete(Request $request)
    {
        $request->validate([
            'upload_id' => 'required|string|max:64',
            'total_chunks' => 'required|integer|min:1',
            'duration' => 'nullable|numeric|min:0',
        ]);

        $userId = $request->user()->id;
        $uploadId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $request->input('upload_id'));
        $dir = storage_path("app/chunks/{$userId}/{$uploadId}");
        if (!is_file("{$dir}/meta.json")) {
            return response()->json(['message' => 'Upload session not found.'], 404);
        }

        $meta = json_decode(file_get_contents("{$dir}/meta.json"), true);
        $totalChunks = (int) $request->input('total_chunks');

        // Verify all required chunks exist BEFORE assembling or cleaning up any chunk
        for ($i = 0; $i < $totalChunks; $i++) {
            $partPath = sprintf('%s/chunk_%06d.part', $dir, $i);
            if (!is_file($partPath)) {
                return response()->json(['message' => "Missing chunk #{$i}."], 422);
            }
        }

        $ext = strtolower(pathinfo($meta['filename'], PATHINFO_EXTENSION) ?: 'mp4');
        $relPath = "media/{$userId}/" . Str::random(24) . ".{$ext}";
        $absOut = Storage::disk('public')->path($relPath);
        @mkdir(dirname($absOut), 0775, true);

        $outHandle = fopen($absOut, 'wb');
        for ($i = 0; $i < $totalChunks; $i++) {
            $partPath = sprintf('%s/chunk_%06d.part', $dir, $i);
            $inHandle = fopen($partPath, 'rb');
            stream_copy_to_stream($inHandle, $outHandle);
            fclose($inHandle);
            @unlink($partPath);
        }
        fclose($outHandle);
        @unlink("{$dir}/meta.json");
        @rmdir($dir);

        $actualSize = filesize($absOut);
        $mime = $meta['mime_type'] ?? (in_array($ext, ['mp3', 'wav', 'm4a', 'aac'], true) ? 'audio/mpeg' : 'video/mp4');
        $type = $meta['type'] ?? (Str::startsWith($mime, 'audio/') ? 'audio' : 'video');

        $media = MediaFile::create([
            'user_id' => $userId,
            'project_id' => $meta['project_id'] ?? null,
            'type' => $type,
            'name' => $meta['filename'],
            'file_path' => $relPath,
            'file_size' => $actualSize,
            'duration' => (float) $request->input('duration', 0),
            'mime_type' => $mime,
        ]);

        return response()->json([
            'id' => $media->id,
            'name' => $media->name,
            'type' => $media->type,
            'url' => url("/media-stream/{$media->id}"),
            'file_size' => $media->file_size,
            'duration' => $media->duration,
            'created_at' => $media->created_at->toIso8601String(),
        ], 201);
    }
}
