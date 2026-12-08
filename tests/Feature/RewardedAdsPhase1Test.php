<?php

namespace Tests\Feature;

use App\Http\Controllers\RewardedAdController;
use App\Models\CreditLedger;
use App\Models\RewardedAdSession;
use App\Models\RewardedAdTransaction;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AdMobSsvVerifier;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RewardedAdsPhase1Test extends TestCase
{
    use RefreshDatabase;

    private $ecPrivateKey;
    private string $ecPublicPem;
    private string $testKeyId = '3335741209';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        // Generate a real ECDSA prime256v1 keypair for authentic AdMob SSV cryptographic testing
        $opensslCfg = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ];
        foreach (['C:/xampp/php/extras/ssl/openssl.cnf', 'C:/xampp/apache/conf/openssl.cnf'] as $cnf) {
            if (is_file($cnf)) {
                $opensslCfg['config'] = $cnf;
                break;
            }
        }
        $this->ecPrivateKey = openssl_pkey_new($opensslCfg);
        $details = openssl_pkey_get_details($this->ecPrivateKey);
        $this->ecPublicPem = $details['key'];

        Cache::put(AdMobSsvVerifier::CACHE_KEY, [
            $this->testKeyId => $this->ecPublicPem,
        ], now()->addHours(12));
    }

    private function buildSignedSsvUrl(array $params, ?string $tamperedSig = null): string
    {
        $queryWithoutSig = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        openssl_sign($queryWithoutSig, $rawSig, $this->ecPrivateKey, OPENSSL_ALGO_SHA256);
        $sigB64Url = rtrim(strtr(base64_encode($rawSig), '+/', '-_'), '=');
        $finalSig = $tamperedSig ?? $sigB64Url;

        return "/api/ads/admob/ssv?{$queryWithoutSig}&signature={$finalSig}&key_id={$this->testKeyId}";
    }

    private function createUserWithPaidCredits(int $paid = 15): User
    {
        $user = User::factory()->create();
        CreditLedger::create([
            'user_id' => $user->id,
            'delta' => $paid,
            'reason' => 'purchase:pack_15',
            'reference' => 'paystack_ref_' . $user->id,
        ]);
        return $user;
    }

    public function test_01_session_creation_and_02_ownership_and_14_pending_grants_zero_credits(): void
    {
        $user = $this->createUserWithPaidCredits(15);
        $other = User::factory()->create();

        Sanctum::actingAs($user);
        $res = $this->postJson('/api/ads/rewarded/session', ['platform' => 'android']);
        $res->assertStatus(201)
            ->assertJsonPath('reward_amount', 1)
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('ad_unit_id', RewardedAdController::TEST_ANDROID_REWARDED_UNIT)
            ->assertJsonPath('remaining_today', 10);

        $uuid = $res->json('session_uuid');

        // Pending/created session grants 0 credits
        $this->assertEquals(15, $user->creditBalance());

        // Owner can check status
        $this->getJson("/api/ads/rewarded/status/{$uuid}")
            ->assertStatus(200)
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('credit_balance', 15);

        // Other user cannot view owner's session
        Sanctum::actingAs($other);
        $this->getJson("/api/ads/rewarded/status/{$uuid}")->assertStatus(404);
    }

    public function test_04_valid_signed_ssv_grants_one_credit_and_preserves_paid_credits(): void
    {
        $user = $this->createUserWithPaidCredits(15);
        Sanctum::actingAs($user);

        $session = $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])->assertStatus(201)->json();

        $url = $this->buildSignedSsvUrl([
            'ad_network' => '5450213213286189855',
            'ad_unit' => $session['ad_unit_id'],
            'custom_data' => $session['custom_data'],
            'reward_amount' => 1,
            'reward_item' => 'vedit_credit',
            'timestamp' => (string) now()->getTimestampMs(),
            'transaction_id' => 'tx_valid_001',
        ]);

        $this->getJson($url)
            ->assertStatus(200)
            ->assertJsonPath('rewarded', true)
            ->assertJsonPath('credits_added', 1);

        // Existing 15 paid credits + 1 rewarded ad credit = 16
        $this->assertEquals(16, $user->creditBalance());
        $this->assertDatabaseHas('credit_ledger', [
            'user_id' => $user->id,
            'delta' => 1,
            'reason' => 'rewarded_ad',
            'reference' => 'admob_ssv:tx_valid_001',
        ]);

        // Summary & status reflect synchronized balance
        $this->getJson('/api/ads/rewarded/summary')
            ->assertStatus(200)
            ->assertJsonPath('earned_today', 1)
            ->assertJsonPath('remaining_today', 9)
            ->assertJsonPath('credit_balance', 16);

        $this->getJson('/api/ads/rewarded/history')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_05_invalid_ssv_signature_is_rejected(): void
    {
        $user = $this->createUserWithPaidCredits(10);
        Sanctum::actingAs($user);
        $session = $this->postJson('/api/ads/rewarded/session', ['platform' => 'ios'])->assertStatus(201)->json();

        $url = $this->buildSignedSsvUrl([
            'ad_unit' => $session['ad_unit_id'],
            'custom_data' => $session['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_bad_sig',
        ], 'INVALID_SIGNATURE_BYTES');

        $this->getJson($url)->assertStatus(403);
        $this->assertEquals(10, $user->creditBalance());
    }

    public function test_03_reward_amount_and_11_incorrect_ad_unit_are_rejected(): void
    {
        $user = $this->createUserWithPaidCredits(10);
        Sanctum::actingAs($user);
        $session = $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])->assertStatus(201)->json();

        // Wrong reward amount (5 instead of 1)
        $badAmtUrl = $this->buildSignedSsvUrl([
            'ad_unit' => $session['ad_unit_id'],
            'custom_data' => $session['custom_data'],
            'reward_amount' => 5,
            'transaction_id' => 'tx_bad_amt',
        ]);
        $this->getJson($badAmtUrl)->assertStatus(422);

        // Wrong ad unit
        $badUnitUrl = $this->buildSignedSsvUrl([
            'ad_unit' => 'ca-app-pub-9999999999999999/1111111111',
            'custom_data' => $session['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_bad_unit',
        ]);
        $this->getJson($badUnitUrl)->assertStatus(422);

        $this->assertEquals(10, $user->creditBalance());
    }

    public function test_06_duplicate_callback_and_07_replayed_transaction_id_do_not_double_credit(): void
    {
        $user = $this->createUserWithPaidCredits(10);
        Sanctum::actingAs($user);

        $s1 = $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])->assertStatus(201)->json();
        $s2 = $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])->assertStatus(201)->json();

        $url1 = $this->buildSignedSsvUrl([
            'ad_unit' => $s1['ad_unit_id'],
            'custom_data' => $s1['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_dup_001',
        ]);

        // First callback awards 1 credit
        $this->getJson($url1)->assertStatus(200)->assertJsonPath('credits_added', 1);
        // Exact duplicate callback is idempotent (no 2nd credit)
        $this->getJson($url1)->assertStatus(200)->assertJsonPath('duplicate', true);
        $this->assertEquals(11, $user->creditBalance());

        // Replaying the same transaction_id on a DIFFERENT session -> 409 Conflict
        $replayUrl = $this->buildSignedSsvUrl([
            'ad_unit' => $s2['ad_unit_id'],
            'custom_data' => $s2['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_dup_001',
        ]);
        $this->getJson($replayUrl)->assertStatus(409);
        $this->assertEquals(11, $user->creditBalance());
    }

    public function test_10_expired_session_is_rejected_and_15_delayed_within_window_succeeds(): void
    {
        $user = $this->createUserWithPaidCredits(10);
        Sanctum::actingAs($user);

        // Delayed within 15-min window (e.g. 10 min later) succeeds
        $sDelayed = $this->postJson('/api/ads/rewarded/session', ['platform' => 'ios'])->assertStatus(201)->json();
        Carbon::setTestNow(Carbon::now('UTC')->addMinutes(10));
        $delayedUrl = $this->buildSignedSsvUrl([
            'ad_unit' => $sDelayed['ad_unit_id'],
            'custom_data' => $sDelayed['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_delayed_ok',
        ]);
        $this->getJson($delayedUrl)->assertStatus(200)->assertJsonPath('rewarded', true);
        $this->assertEquals(11, $user->creditBalance());

        // Expired session (> 15 min) is rejected with 410
        $sExpired = $this->postJson('/api/ads/rewarded/session', ['platform' => 'ios'])->assertStatus(201)->json();
        Carbon::setTestNow(Carbon::now('UTC')->addMinutes(20));
        $expiredUrl = $this->buildSignedSsvUrl([
            'ad_unit' => $sExpired['ad_unit_id'],
            'custom_data' => $sExpired['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_expired_001',
        ]);
        $this->getJson($expiredUrl)->assertStatus(410);
        $this->assertEquals(11, $user->creditBalance());

        Carbon::setTestNow();
    }

    public function test_08_daily_limit_17_cross_device_09_concurrent_and_18_utc_midnight_reset(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 23, 50, 0, 'UTC'));
        $user = $this->createUserWithPaidCredits(0);
        Sanctum::actingAs($user);

        // Pre-create 11 sessions (mix of Android and iOS to verify cross-device shared limit & concurrent cap)
        $sessions = [];
        for ($i = 0; $i < 11; $i++) {
            $platform = $i % 2 === 0 ? 'android' : 'ios';
            $sessions[] = $this->postJson('/api/ads/rewarded/session', ['platform' => $platform])->assertStatus(201)->json();
        }

        // First 10 SSV callbacks succeed across Android + iOS
        for ($i = 0; $i < 10; $i++) {
            $url = $this->buildSignedSsvUrl([
                'ad_unit' => $sessions[$i]['ad_unit_id'],
                'custom_data' => $sessions[$i]['custom_data'],
                'reward_amount' => 1,
                'transaction_id' => "tx_daily_{$i}",
            ]);
            $this->getJson($url)->assertStatus(200);
        }
        $this->assertEquals(10, $user->creditBalance());

        // 11th pre-created session (simulating concurrent reward attempt) is rejected with 429
        $url11 = $this->buildSignedSsvUrl([
            'ad_unit' => $sessions[10]['ad_unit_id'],
            'custom_data' => $sessions[10]['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_daily_10_overflow',
        ]);
        $this->getJson($url11)->assertStatus(429);
        $this->assertEquals(10, $user->creditBalance());

        // Creating a new session on same UTC day is blocked with 429
        $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])->assertStatus(429);

        // Advance past 00:00 UTC midnight -> daily limit resets cleanly!
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 0, 0, 5, 'UTC'));
        $nextDaySession = $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])
            ->assertStatus(201)
            ->assertJsonPath('remaining_today', 10)
            ->json();

        $nextDayUrl = $this->buildSignedSsvUrl([
            'ad_unit' => $nextDaySession['ad_unit_id'],
            'custom_data' => $nextDaySession['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_next_utc_day_1',
        ]);
        $this->getJson($nextDayUrl)->assertStatus(200);
        $this->assertEquals(11, $user->creditBalance());

        Carbon::setTestNow();
    }

    public function test_19_google_public_key_retrieval_failure_fails_closed(): void
    {
        $user = $this->createUserWithPaidCredits(10);
        Sanctum::actingAs($user);
        $session = $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])->assertStatus(201)->json();

        // Clear cached keys and simulate Google endpoint outage
        Cache::forget(AdMobSsvVerifier::CACHE_KEY);
        Http::fake([
            AdMobSsvVerifier::GOOGLE_KEYS_URL => Http::response('Service Unavailable', 503),
        ]);

        $url = $this->buildSignedSsvUrl([
            'ad_unit' => $session['ad_unit_id'],
            'custom_data' => $session['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_key_outage',
        ]);

        $this->getJson($url)->assertStatus(503);
        $this->assertEquals(10, $user->creditBalance());
    }

    public function test_20_disabled_rewarded_ads_blocks_session_and_ssv(): void
    {
        $user = $this->createUserWithPaidCredits(10);
        Sanctum::actingAs($user);
        $session = $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])->assertStatus(201)->json();

        // Disable rewarded ads globally via SystemSetting
        SystemSetting::set('monetisation', 'rewarded_ads_enabled', '0');

        // New session creation blocked
        $this->postJson('/api/ads/rewarded/session', ['platform' => 'android'])->assertStatus(403);

        // SSV callback blocked
        $url = $this->buildSignedSsvUrl([
            'ad_unit' => $session['ad_unit_id'],
            'custom_data' => $session['custom_data'],
            'reward_amount' => 1,
            'transaction_id' => 'tx_disabled_001',
        ]);
        $this->getJson($url)->assertStatus(403);
        $this->assertEquals(10, $user->creditBalance());
    }
}
