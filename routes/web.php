<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $plans = \App\Models\Plan::where('active', true)->orderBy('price_minor', 'asc')->get();
    return view('welcome', compact('plans'));
});

Route::get('/studio', function () {
    return response()->view('studio')->withHeaders([
        'Cross-Origin-Opener-Policy' => 'same-origin',
        'Cross-Origin-Embedder-Policy' => 'credentialless',
    ]);
});

Route::get('/developer', function () {
    return view('developer');
});

// Extension-free landing page demo video stream (supports HTTP Range seeking)
Route::get('/demo-video', function () {
    $path = public_path('media/vedit-ai-demo.mp4');
    if (!is_file($path)) {
        abort(404);
    }
    return response()->file($path, [
        'Content-Type' => 'video/mp4',
        'Cache-Control' => 'public, max-age=86400',
    ]);
});

// Extension-free media stream route (bypasses nginx static file 404, supports HTTP Range seeking & COEP)
Route::get('/media-stream/{id}', function (int $id) {
    $media = \App\Models\MediaFile::findOrFail($id);
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    if (!$disk->exists($media->file_path)) {
        abort(404);
    }
    return response()->file($disk->path($media->file_path), [
        'Content-Type' => $media->mime_type ?: 'video/mp4',
        'Cross-Origin-Resource-Policy' => 'same-origin',
        'Cache-Control' => 'public, max-age=86400',
    ]);
});

// Extension-free cloud export download route
Route::get('/export-stream/{id}', function (int $id) {
    $export = \App\Models\ProjectExport::findOrFail($id);
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    if (!$export->file_path || !$disk->exists($export->file_path)) {
        abort(404);
    }
    $ext = pathinfo($export->file_path, PATHINFO_EXTENSION) ?: 'mp4';
    $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $export->preset ?: 'vedit_export') . '.' . $ext;
    return response()->download($disk->path($export->file_path), $safeName, [
        'Cross-Origin-Resource-Policy' => 'same-origin',
    ]);
});

