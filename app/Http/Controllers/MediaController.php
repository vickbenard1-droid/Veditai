<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type');
        $query = MediaFile::where('user_id', $request->user()->id);

        if ($type && in_array($type, ['video', 'audio'])) {
            $query->where('type', $type);
        }

        $files = $query->orderBy('created_at', 'desc')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'type' => $item->type,
                'url' => url("/media-stream/{$item->id}"),
                'file_size' => $item->file_size,
                'duration' => $item->duration,
                'thumbnail_url' => $item->thumbnail_path ? Storage::disk('public')->url($item->thumbnail_path) : null,
                'created_at' => $item->created_at->toIso8601String(),
            ];
        });

        return response()->json($files);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:204800', // max 200MB
            'type' => 'nullable|string|in:video,audio',
            'project_id' => 'nullable|integer|exists:projects,id',
            'duration' => 'nullable|numeric',
        ]);

        $file = $request->file('file');
        $mime = $file->getMimeType();
        $type = $request->input('type');

        if (!$type) {
            $type = Str::startsWith($mime, 'audio/') ? 'audio' : 'video';
        }

        $userId = $request->user()->id;
        $filename = Str::random(24) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("media/{$userId}", $filename, 'public');

        $media = MediaFile::create([
            'user_id' => $userId,
            'project_id' => $request->input('project_id'),
            'type' => $type,
            'name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'duration' => (float) ($request->input('duration', 0)),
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

    public function destroy(Request $request, $id)
    {
        $media = MediaFile::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$media) {
            return response()->json(['message' => 'Media file not found'], 404);
        }

        if (Storage::disk('public')->exists($media->file_path)) {
            Storage::disk('public')->delete($media->file_path);
        }

        if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json(['message' => 'Media file deleted successfully']);
    }
}
