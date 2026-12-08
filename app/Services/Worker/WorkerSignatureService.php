<?php

namespace App\Services\Worker;

use Illuminate\Support\Facades\Cache;

class WorkerSignatureService
{
    public const MAX_CLOCK_SKEW_SEC = 300;

    public function secret(): string
    {
        return (string) config('vedit.worker_secret', env('VEDIT_WORKER_SECRET', ''));
    }

    public function sign(string $rawBody, int $timestamp, string $nonce, ?string $secretOverride = null): string
    {
        $secret = $secretOverride ?? $this->secret();
        return hash_hmac('sha256', "{$timestamp}.{$nonce}.{$rawBody}", $secret);
    }

    /**
     * Verify HMAC-SHA256 signature, timestamp freshness (±300s), and one-time nonce replay protection.
     */
    public function verify(string $rawBody, ?string $signature, ?string $timestampStr, ?string $nonce, ?string $workerId): array
    {
        $secret = $this->secret();
        if ($secret === '') {
            return ['valid' => false, 'status' => 503, 'reason' => 'Worker HMAC secret is not configured.'];
        }
        if (!$signature || !$timestampStr || !$nonce || !$workerId) {
            return ['valid' => false, 'status' => 401, 'reason' => 'Missing worker authentication headers.'];
        }

        $ts = (int) $timestampStr;
        if (abs(time() - $ts) > self::MAX_CLOCK_SKEW_SEC) {
            return ['valid' => false, 'status' => 401, 'reason' => 'Expired worker request timestamp.'];
        }

        $expected = $this->sign($rawBody, $ts, $nonce, $secret);
        if (!hash_equals($expected, $signature)) {
            return ['valid' => false, 'status' => 403, 'reason' => 'Invalid HMAC-SHA256 worker signature.'];
        }

        $nonceKey = 'vedit_worker_nonce:' . hash('sha256', "{$workerId}:{$nonce}");
        if (!Cache::add($nonceKey, 1, self::MAX_CLOCK_SKEW_SEC * 2)) {
            return ['valid' => false, 'status' => 409, 'reason' => 'Replayed worker request nonce detected.'];
        }

        return ['valid' => true, 'status' => 200, 'reason' => 'verified'];
    }
}
