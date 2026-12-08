<?php

namespace App\Services;

use App\Models\ProjectExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ExternalRenderService
{
    public function isConfigured(): bool
    {
        return !empty($this->workerUrl()) && !empty($this->workerSecret());
    }

    public function workerUrl(): string
    {
        return rtrim((string) env('RENDER_WORKER_URL', ''), '/');
    }

    public function workerSecret(): string
    {
        return (string) env('RENDER_WORKER_SECRET', '');
    }

    /**
     * Sign an outgoing JSON payload with HMAC-SHA256 + timestamp + nonce.
     */
    public function signPayload(string $rawBody): array
    {
        $ts = (string) time();
        $nonce = Str::lower(Str::random(24));
        $sig = hash_hmac('sha256', "{$ts}.{$nonce}.{$rawBody}", $this->workerSecret());

        return [
            'X-Vedit-Timestamp' => $ts,
            'X-Vedit-Nonce' => $nonce,
            'X-Vedit-Signature' => $sig,
        ];
    }

    /**
     * Verify an incoming HMAC-signed callback from the external render worker
     * with ±5 minute timestamp window and nonce replay protection.
     */
    public function verifyIncomingRequest(Request $request, ?string $rawBodyOverride = null): bool
    {
        $secret = $this->workerSecret();
        if ($secret === '') {
            return false;
        }

        $ts = (string) $request->header('X-Vedit-Timestamp', '');
        $nonce = (string) $request->header('X-Vedit-Nonce', '');
        $sig = (string) $request->header('X-Vedit-Signature', '');

        if ($ts === '' || $nonce === '' || $sig === '' || !ctype_digit($ts)) {
            return false;
        }

        if (abs(time() - (int) $ts) > 300) {
            return false; // Stale timestamp (> 5 min)
        }

        $replayKey = 'vedit_worker_nonce:' . hash('sha256', $nonce);
        if (Cache::has($replayKey)) {
            return false; // Replay detected
        }

        $body = $rawBodyOverride !== null ? $rawBodyOverride : $request->getContent();
        $expected = hash_hmac('sha256', "{$ts}.{$nonce}.{$body}", $secret);

        if (!hash_equals($expected, $sig)) {
            return false;
        }

        Cache::put($replayKey, 1, 600);
        return true;
    }

    /**
     * Dispatch a multi-clip export job to the external Ubuntu FFmpeg render worker.
     */
    public function dispatchJob(ProjectExport $export, array $segments, array $settings): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('External rendering worker is not configured (set RENDER_WORKER_URL and RENDER_WORKER_SECRET).');
        }

        // Attach short-lived (30-min) signed download URLs for each authorized source media clip
        $signedSegments = [];
        foreach ($segments as $seg) {
            $mediaId = (int) ($seg['media_id'] ?? 0);
            $signedUrl = !empty($seg['signed_url'])
                ? $seg['signed_url']
                : URL::temporarySignedRoute('worker.media.download', now()->addMinutes(30), ['id' => $mediaId]);

            $signedSegments[] = [
                'media_id' => $mediaId,
                'url' => $signedUrl,
                'start' => (float) ($seg['start'] ?? 0),
                'end' => isset($seg['end']) ? (float) $seg['end'] : null,
            ];
        }

        $payload = [
            'export_id' => $export->id,
            'export_name' => $export->preset ?: 'vedit_export',
            'aspect_ratio' => $export->aspect_ratio ?: '16:9',
            'width' => (int) ($export->width ?: 1920),
            'height' => (int) ($export->height ?: 1080),
            'fps' => (int) ($settings['fps'] ?? 30),
            'bitrate_kbps' => (int) ($settings['bitrate_kbps'] ?? 6000),
            'color_preset' => (string) ($settings['color_preset'] ?? 'natural'),
            'transition' => (string) ($settings['transition'] ?? 'cut'),
            'transition_duration' => (float) ($settings['transition_duration'] ?? 0.35),
            'segments' => $signedSegments,
            'callbacks' => [
                'progress' => url("/api/worker/exports/{$export->id}/progress"),
                'complete' => url("/api/worker/exports/{$export->id}/complete"),
                'fail' => url("/api/worker/exports/{$export->id}/fail"),
            ],
        ];

        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $headers = array_merge($this->signPayload($raw), [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ]);

        $res = Http::withHeaders($headers)
            ->timeout(20)
            ->withBody($raw, 'application/json')
            ->post($this->workerUrl() . '/jobs');

        if (!$res->successful()) {
            throw new \RuntimeException('Render worker rejected job (HTTP ' . $res->status() . '): ' . substr($res->body(), 0, 200));
        }

        return (array) $res->json();
    }

    public function cancelJob(int $exportId): void
    {
        if (!$this->isConfigured()) {
            return;
        }
        $raw = json_encode(['export_id' => $exportId]);
        try {
            Http::withHeaders(array_merge($this->signPayload($raw), ['Content-Type' => 'application/json']))
                ->timeout(10)
                ->withBody($raw, 'application/json')
                ->post($this->workerUrl() . "/jobs/{$exportId}/cancel");
        } catch (\Throwable $e) {
            // Non-fatal if worker is unreachable
        }
    }
}
