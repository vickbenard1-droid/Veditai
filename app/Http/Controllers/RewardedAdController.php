<?php

namespace App\Http\Controllers;

use App\Models\CreditLedger;
use App\Models\RewardedAdSession;
use App\Models\RewardedAdTransaction;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AdMobSsvVerifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RewardedAdController extends Controller
{
    public const TEST_ANDROID_REWARDED_UNIT = 'ca-app-pub-3940256099942544/5224354917';
    public const TEST_IOS_REWARDED_UNIT = 'ca-app-pub-3940256099942544/1712485313';

    public function __construct(protected AdMobSsvVerifier $verifier) {}

    public static function settings(): array
    {
        $enabled = filter_var(SystemSetting::get('rewarded_ads_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $androidEnabled = filter_var(SystemSetting::get('rewarded_ads_android_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $iosEnabled = filter_var(SystemSetting::get('rewarded_ads_ios_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $testMode = filter_var(SystemSetting::get('rewarded_ads_test_mode', '1'), FILTER_VALIDATE_BOOLEAN);
        $rewardAmount = max(1, (int) SystemSetting::get('rewarded_ads_reward_amount', '1'));
        $dailyLimit = max(1, (int) SystemSetting::get('rewarded_ads_daily_limit', '10'));

        $androidUnit = $testMode
            ? self::TEST_ANDROID_REWARDED_UNIT
            : (string) SystemSetting::get('admob_android_rewarded_unit_id', self::TEST_ANDROID_REWARDED_UNIT);
        $iosUnit = $testMode
            ? self::TEST_IOS_REWARDED_UNIT
            : (string) SystemSetting::get('admob_ios_rewarded_unit_id', self::TEST_IOS_REWARDED_UNIT);

        return [
            'enabled' => $enabled,
            'android_enabled' => $androidEnabled,
            'ios_enabled' => $iosEnabled,
            'test_mode' => $testMode,
            'provider' => (string) SystemSetting::get('rewarded_ads_provider', 'admob'),
            'reward_amount' => $rewardAmount,
            'daily_limit' => $dailyLimit,
            'android_ad_unit_id' => $androidUnit,
            'ios_ad_unit_id' => $iosUnit,
        ];
    }

    protected function verifiedCountTodayUtc(int $userId): int
    {
        $startOfUtcDay = Carbon::now('UTC')->startOfDay();
        return RewardedAdTransaction::where('user_id', $userId)
            ->where('status', 'rewarded')
            ->where('rewarded_at', '>=', $startOfUtcDay)
            ->count();
    }

    /**
     * GET /api/ads/rewarded/summary
     */
    public function summary(Request $request)
    {
        $user = $request->user();
        $cfg = self::settings();
        $earnedToday = $this->verifiedCountTodayUtc($user->id);
        $remaining = max(0, $cfg['daily_limit'] - $earnedToday);
        $nextReset = Carbon::now('UTC')->addDay()->startOfDay()->toIso8601String();

        return response()->json([
            'enabled' => $cfg['enabled'],
            'provider' => $cfg['provider'],
            'reward_amount' => $cfg['reward_amount'],
            'daily_limit' => $cfg['daily_limit'],
            'earned_today' => $earnedToday,
            'remaining_today' => $remaining,
            'credit_balance' => $user->creditBalance(),
            'next_reset_utc' => $nextReset,
        ]);
    }

    /**
     * GET /api/ads/rewarded/history
     */
    public function history(Request $request)
    {
        $rows = RewardedAdTransaction::where('user_id', $request->user()->id)
            ->latest('rewarded_at')
            ->paginate(20);

        return response()->json($rows);
    }

    /**
     * POST /api/ads/rewarded/session
     */
    public function createSession(Request $request)
    {
        $data = $request->validate([
            'platform' => 'required|string|in:android,ios',
        ]);

        $cfg = self::settings();
        if (!$cfg['enabled']) {
            return response()->json(['message' => 'Rewarded advertisements are currently disabled.'], 403);
        }
        if ($data['platform'] === 'android' && !$cfg['android_enabled']) {
            return response()->json(['message' => 'Rewarded advertisements are disabled on Android.'], 403);
        }
        if ($data['platform'] === 'ios' && !$cfg['ios_enabled']) {
            return response()->json(['message' => 'Rewarded advertisements are disabled on iOS.'], 403);
        }

        $user = $request->user();
        $earnedToday = $this->verifiedCountTodayUtc($user->id);
        if ($earnedToday >= $cfg['daily_limit']) {
            return response()->json([
                'message' => "You have earned all {$cfg['daily_limit']} free credits available today. Come back tomorrow.",
                'earned_today' => $earnedToday,
                'daily_limit' => $cfg['daily_limit'],
                'remaining_today' => 0,
            ], 429);
        }

        $uuid = (string) Str::uuid();
        $adUnitId = $data['platform'] === 'android' ? $cfg['android_ad_unit_id'] : $cfg['ios_ad_unit_id'];
        $custom = $this->verifier->buildCustomData($uuid);
        $expiresAt = Carbon::now('UTC')->addMinutes(15);

        $session = RewardedAdSession::create([
            'uuid' => $uuid,
            'user_id' => $user->id,
            'provider' => $cfg['provider'],
            'platform' => $data['platform'],
            'ad_unit_id' => $adUnitId,
            'reward_amount' => $cfg['reward_amount'],
            'custom_data_hash' => $custom['hash'],
            'status' => 'created',
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'session_uuid' => $session->uuid,
            'provider' => $session->provider,
            'platform' => $session->platform,
            'ad_unit_id' => $session->ad_unit_id,
            'reward_amount' => $session->reward_amount,
            'custom_data' => $custom['custom_data'],
            'status' => $session->status,
            'expires_at' => $session->expires_at->toIso8601String(),
            'remaining_today' => max(0, $cfg['daily_limit'] - $earnedToday),
        ], 201);
    }

    /**
     * GET /api/ads/rewarded/status/{uuid}
     */
    public function status(Request $request, string $uuid)
    {
        $user = $request->user();
        $session = RewardedAdSession::where('uuid', $uuid)
            ->where('user_id', $user->id)
            ->first();

        if (!$session) {
            return response()->json(['message' => 'Reward session not found.'], 404);
        }

        if ($session->status === 'created' && $session->expires_at->isPast()) {
            $session->update(['status' => 'expired']);
        }

        $cfg = self::settings();
        $earnedToday = $this->verifiedCountTodayUtc($user->id);

        return response()->json([
            'session_uuid' => $session->uuid,
            'status' => $session->status,
            'reward_amount' => $session->reward_amount,
            'rewarded_at' => $session->rewarded_at?->toIso8601String(),
            'credit_balance' => $user->creditBalance(),
            'earned_today' => $earnedToday,
            'remaining_today' => max(0, $cfg['daily_limit'] - $earnedToday),
        ]);
    }

    /**
     * GET /api/ads/admob/ssv — Official Google AdMob Server-Side Verification callback.
     */
    public function admobSsvCallback(Request $request)
    {
        $cfg = self::settings();
        if (!$cfg['enabled']) {
            return response()->json(['message' => 'Rewarded ads are disabled.'], 403);
        }

        $rawQuery = (string) $request->server('QUERY_STRING', '');
        $signature = $request->query('signature');
        $keyId = $request->query('key_id');

        $sigCheck = $this->verifier->verifyQueryString($rawQuery, $signature, $keyId);
        if (!$sigCheck['valid']) {
            return response()->json(['message' => $sigCheck['reason']], $sigCheck['status']);
        }

        $txId = trim((string) $request->query('transaction_id', ''));
        $adUnit = trim((string) $request->query('ad_unit', ''));
        $rewardAmount = (int) $request->query('reward_amount', 0);
        $rawCustomData = $request->query('custom_data');

        if ($txId === '' || $adUnit === '') {
            return response()->json(['message' => 'Missing transaction_id or ad_unit.'], 422);
        }

        $sessionUuid = $this->verifier->parseCustomData($rawCustomData);
        if (!$sessionUuid) {
            return response()->json(['message' => 'Invalid or tampered custom_data.'], 403);
        }

        $session = RewardedAdSession::where('uuid', $sessionUuid)->first();
        if (!$session) {
            return response()->json(['message' => 'Reward session not found.'], 404);
        }

        if (!hash_equals($session->custom_data_hash, hash('sha256', (string) $rawCustomData))) {
            return response()->json(['message' => 'custom_data hash mismatch.'], 403);
        }

        if ($adUnit !== $session->ad_unit_id) {
            return response()->json(['message' => 'Unrecognized or mismatched ad_unit.'], 422);
        }

        if ($rewardAmount !== $session->reward_amount) {
            return response()->json(['message' => 'Invalid reward_amount.'], 422);
        }

        $result = DB::transaction(function () use ($session, $txId, $adUnit, $cfg) {
            // Lock user row to prevent concurrent daily-limit bypass
            User::whereKey($session->user_id)->lockForUpdate()->first();
            $lockedSession = RewardedAdSession::whereKey($session->id)->lockForUpdate()->first();

            // Check if this provider transaction_id was already processed
            $existingTx = RewardedAdTransaction::where('provider_transaction_id', $txId)->first();
            if ($existingTx) {
                if ((int) $existingTx->reward_session_id === (int) $lockedSession->id) {
                    return ['status' => 200, 'body' => ['ok' => true, 'duplicate' => true, 'rewarded' => true]];
                }
                return ['status' => 409, 'body' => ['message' => 'Duplicate provider transaction_id replayed on another session.']];
            }

            if ($lockedSession->status === 'rewarded') {
                return ['status' => 200, 'body' => ['ok' => true, 'duplicate' => true, 'rewarded' => true]];
            }

            if ($lockedSession->expires_at->isPast()) {
                $lockedSession->update(['status' => 'expired']);
                return ['status' => 410, 'body' => ['message' => 'Reward session has expired.']];
            }

            $earnedToday = $this->verifiedCountTodayUtc($lockedSession->user_id);
            if ($earnedToday >= $cfg['daily_limit']) {
                $lockedSession->update(['status' => 'rejected']);
                return ['status' => 429, 'body' => ['message' => 'Daily rewarded ad limit reached.']];
            }

            $nowUtc = Carbon::now('UTC');

            $ledger = CreditLedger::create([
                'user_id' => $lockedSession->user_id,
                'delta' => $lockedSession->reward_amount,
                'reason' => 'rewarded_ad',
                'reference' => 'admob_ssv:' . $txId,
            ]);

            RewardedAdTransaction::create([
                'user_id' => $lockedSession->user_id,
                'reward_session_id' => $lockedSession->id,
                'provider' => $lockedSession->provider,
                'provider_transaction_id' => $txId,
                'ad_unit_id' => $adUnit,
                'platform' => $lockedSession->platform,
                'reward_amount' => $lockedSession->reward_amount,
                'credit_ledger_id' => $ledger->id,
                'status' => 'rewarded',
                'verified_at' => $nowUtc,
                'rewarded_at' => $nowUtc,
            ]);

            $lockedSession->update([
                'status' => 'rewarded',
                'verified_at' => $nowUtc,
                'rewarded_at' => $nowUtc,
            ]);

            return ['status' => 200, 'body' => ['ok' => true, 'rewarded' => true, 'credits_added' => $lockedSession->reward_amount]];
        });

        return response()->json($result['body'], $result['status']);
    }
}
