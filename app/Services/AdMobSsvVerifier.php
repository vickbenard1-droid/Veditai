<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AdMobSsvVerifier
{
    public const GOOGLE_KEYS_URL = 'https://www.gstatic.com/admob/reward/verifier-keys.json';
    public const CACHE_KEY = 'vedit_admob_ssv_public_keys';

    /**
     * Build opaque, tamper-proof custom_data for AdMob SSV (never contains PII).
     */
    public function buildCustomData(string $sessionUuid): array
    {
        $sig = hash_hmac('sha256', $sessionUuid, (string) config('app.key'));
        $encoded = json_encode(['sid' => $sessionUuid, 'sig' => $sig]);
        return [
            'custom_data' => $encoded,
            'hash' => hash('sha256', $encoded),
        ];
    }

    /**
     * Parse and verify opaque custom_data, returning the session UUID if valid.
     */
    public function parseCustomData(?string $raw): ?string
    {
        if (!$raw) {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['sid']) || empty($decoded['sig'])) {
            return null;
        }
        $expected = hash_hmac('sha256', (string) $decoded['sid'], (string) config('app.key'));
        if (!hash_equals($expected, (string) $decoded['sig'])) {
            return null;
        }
        return (string) $decoded['sid'];
    }

    /**
     * Fetch and cache Google's official AdMob SSV public keys.
     * Returns associative array [key_id => pem] or null on retrieval failure.
     */
    public function fetchPublicKeys(bool $forceRefresh = false): ?array
    {
        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY);
        }

        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        try {
            $resp = Http::timeout(8)->get(self::GOOGLE_KEYS_URL);
            if (!$resp->ok()) {
                return null;
            }
            $json = $resp->json();
            if (!is_array($json) || empty($json['keys'])) {
                return null;
            }
            $map = [];
            foreach ($json['keys'] as $entry) {
                if (!empty($entry['keyId']) && !empty($entry['pem'])) {
                    $map[(string) $entry['keyId']] = (string) $entry['pem'];
                }
            }
            if (empty($map)) {
                return null;
            }
            Cache::put(self::CACHE_KEY, $map, now()->addHours(12));
            return $map;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Verify an AdMob SSV callback raw query string using ECDSA-SHA256.
     */
    public function verifyQueryString(string $rawQueryString, ?string $signatureB64Url, ?string $keyId): array
    {
        if (!$signatureB64Url || !$keyId) {
            return ['valid' => false, 'status' => 403, 'reason' => 'Missing signature or key_id.'];
        }

        $sigPos = strpos($rawQueryString, '&signature=');
        if ($sigPos === false) {
            return ['valid' => false, 'status' => 403, 'reason' => 'Malformed SSV query string.'];
        }
        $message = substr($rawQueryString, 0, $sigPos);

        $keys = $this->fetchPublicKeys(false);
        if ($keys === null) {
            return ['valid' => false, 'status' => 503, 'reason' => 'Unable to retrieve Google SSV public keys.'];
        }

        if (!isset($keys[(string) $keyId])) {
            $keys = $this->fetchPublicKeys(true);
            if ($keys === null) {
                return ['valid' => false, 'status' => 503, 'reason' => 'Unable to retrieve Google SSV public keys.'];
            }
            if (!isset($keys[(string) $keyId])) {
                return ['valid' => false, 'status' => 403, 'reason' => 'Unknown AdMob key_id.'];
            }
        }

        $pem = $keys[(string) $keyId];
        $sigBytes = self::base64UrlDecode($signatureB64Url);
        if ($sigBytes === false || $sigBytes === '') {
            return ['valid' => false, 'status' => 403, 'reason' => 'Invalid signature encoding.'];
        }

        $verified = @openssl_verify($message, $sigBytes, $pem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            return ['valid' => false, 'status' => 403, 'reason' => 'Invalid AdMob SSV cryptographic signature.'];
        }

        return ['valid' => true, 'status' => 200, 'reason' => 'verified'];
    }

    public static function base64UrlDecode(string $input): string|false
    {
        $replaced = strtr($input, '-_', '+/');
        $pad = strlen($replaced) % 4;
        if ($pad > 0) {
            $replaced .= str_repeat('=', 4 - $pad);
        }
        return base64_decode($replaced, true);
    }
}
