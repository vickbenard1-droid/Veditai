<?php

namespace App\Http\Controllers;

use App\Models\RewardedAdSession;
use App\Models\RewardedAdTransaction;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminRewardedAdsController extends Controller
{
    public function getConfig()
    {
        $cfg = RewardedAdController::settings();

        $totalSessions = RewardedAdSession::count();
        $verifiedRewards = RewardedAdTransaction::where('status', 'rewarded')->count();
        $failedSessions = RewardedAdSession::whereIn('status', ['failed', 'rejected', 'expired'])->count();
        $pendingSessions = RewardedAdSession::whereIn('status', ['created', 'ad_started', 'client_completed', 'verification_pending'])->count();
        $creditsDistributed = (int) RewardedAdTransaction::where('status', 'rewarded')->sum('reward_amount');
        $dailyActiveEarners = RewardedAdTransaction::where('status', 'rewarded')
            ->where('rewarded_at', '>=', Carbon::now('UTC')->startOfDay())
            ->distinct('user_id')
            ->count('user_id');

        $androidRewards = RewardedAdTransaction::where('status', 'rewarded')->where('platform', 'android')->count();
        $iosRewards = RewardedAdTransaction::where('status', 'rewarded')->where('platform', 'ios')->count();
        $completionRate = $totalSessions > 0 ? round(($verifiedRewards / $totalSessions) * 100, 1) : 0.0;

        return response()->json([
            'config' => [
                'enabled' => $cfg['enabled'],
                'android_enabled' => $cfg['android_enabled'],
                'ios_enabled' => $cfg['ios_enabled'],
                'test_mode' => $cfg['test_mode'],
                'provider' => $cfg['provider'],
                'reward_amount' => $cfg['reward_amount'],
                'daily_limit' => $cfg['daily_limit'],
                'admob_android_app_id' => (string) SystemSetting::get('admob_android_app_id', ''),
                'admob_android_rewarded_unit_id' => (string) SystemSetting::get('admob_android_rewarded_unit_id', ''),
                'admob_ios_app_id' => (string) SystemSetting::get('admob_ios_app_id', ''),
                'admob_ios_rewarded_unit_id' => (string) SystemSetting::get('admob_ios_rewarded_unit_id', ''),
                'ssv_callback_url' => url('/api/ads/admob/ssv'),
                'ssv_verification_status' => function_exists('openssl_verify') ? 'ready_ecdsa_sha256' : 'openssl_missing',
            ],
            'analytics' => [
                'total_sessions' => $totalSessions,
                'verified_rewards' => $verifiedRewards,
                'failed_sessions' => $failedSessions,
                'pending_sessions' => $pendingSessions,
                'credits_distributed' => $creditsDistributed,
                'daily_active_earners' => $dailyActiveEarners,
                'platform_breakdown' => [
                    'android' => $androidRewards,
                    'ios' => $iosRewards,
                ],
                'completion_rate_percent' => $completionRate,
                'revenue_status' => 'Unavailable — AdMob Reporting API not connected',
            ],
        ]);
    }

    public function updateConfig(Request $request)
    {
        $data = $request->validate([
            'enabled' => 'required|boolean',
            'android_enabled' => 'required|boolean',
            'ios_enabled' => 'required|boolean',
            'test_mode' => 'required|boolean',
            'provider' => 'required|string|in:admob',
            'reward_amount' => 'required|integer|min:1|max:50',
            'daily_limit' => 'required|integer|min:1|max:100',
            'admob_android_app_id' => 'nullable|string|max:120',
            'admob_android_rewarded_unit_id' => 'nullable|string|max:120',
            'admob_ios_app_id' => 'nullable|string|max:120',
            'admob_ios_rewarded_unit_id' => 'nullable|string|max:120',
        ]);

        SystemSetting::set('monetisation', 'rewarded_ads_enabled', $data['enabled'] ? '1' : '0');
        SystemSetting::set('monetisation', 'rewarded_ads_android_enabled', $data['android_enabled'] ? '1' : '0');
        SystemSetting::set('monetisation', 'rewarded_ads_ios_enabled', $data['ios_enabled'] ? '1' : '0');
        SystemSetting::set('monetisation', 'rewarded_ads_test_mode', $data['test_mode'] ? '1' : '0');
        SystemSetting::set('monetisation', 'rewarded_ads_provider', $data['provider']);
        SystemSetting::set('monetisation', 'rewarded_ads_reward_amount', (string) $data['reward_amount']);
        SystemSetting::set('monetisation', 'rewarded_ads_daily_limit', (string) $data['daily_limit']);

        foreach ([
            'admob_android_app_id',
            'admob_android_rewarded_unit_id',
            'admob_ios_app_id',
            'admob_ios_rewarded_unit_id',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                SystemSetting::set('monetisation', $field, trim((string) ($data[$field] ?? '')));
            }
        }

        return $this->getConfig();
    }
}
