<?php

namespace Tests\Feature;

use App\Models\CreditLedger;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaystackWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function postWebhook(array $payload, string $secret = 'secret_key'): \Illuminate\Testing\TestResponse
    {
        $content = json_encode($payload);
        $signature = hash_hmac('sha512', $content, $secret);

        return $this->call(
            'POST',
            '/api/paystack/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
            ],
            $content
        );
    }

    public function test_bad_signature_returns_401()
    {
        config(['vedit.paystack_secret' => 'valid_secret']);

        $payload = ['event' => 'charge.success', 'data' => []];
        $content = json_encode($payload);

        $response = $this->call(
            'POST',
            '/api/paystack/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYSTACK_SIGNATURE' => 'invalid_signature_hash',
            ],
            $content
        );

        $response->assertStatus(401);
    }

    public function test_charge_success_grants_plan_credits()
    {
        config(['vedit.paystack_secret' => 'valid_secret']);

        $user = User::factory()->create(['email' => 'buyer@example.com']);
        $plan = Plan::factory()->create([
            'code' => 'pack_5',
            'type' => 'onetime',
            'credits' => 5,
        ]);

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'ref_12345',
                'amount' => 500000,
                'metadata' => [
                    'user_id' => $user->id,
                    'plan_code' => $plan->code,
                ],
                'customer' => [
                    'email' => $user->email,
                    'customer_code' => 'CUS_123',
                ],
            ],
        ];

        $response = $this->postWebhook($payload, 'valid_secret');

        $response->assertStatus(200);

        $this->assertEquals(5, $user->creditBalance());
        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'reference' => 'ref_12345',
        ]);
        $this->assertDatabaseHas('credit_ledger', [
            'user_id' => $user->id,
            'delta' => 5,
            'reference' => 'ref_12345',
        ]);
    }

    public function test_duplicate_reference_is_ignored()
    {
        config(['vedit.paystack_secret' => 'valid_secret']);

        $user = User::factory()->create(['email' => 'duplicate@example.com']);
        $plan = Plan::factory()->create([
            'code' => 'pack_5',
            'type' => 'onetime',
            'credits' => 5,
        ]);

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'ref_dup_999',
                'amount' => 500000,
                'metadata' => [
                    'user_id' => $user->id,
                    'plan_code' => $plan->code,
                ],
                'customer' => [
                    'email' => $user->email,
                    'customer_code' => 'CUS_dup',
                ],
            ],
        ];

        // First webhook delivery
        $res1 = $this->postWebhook($payload, 'valid_secret');
        $res1->assertStatus(200);
        $this->assertEquals(5, $user->creditBalance());

        // Duplicate delivery with same reference
        $res2 = $this->postWebhook($payload, 'valid_secret');
        $res2->assertStatus(200);
        $this->assertEquals(5, $user->creditBalance());

        $this->assertEquals(1, Payment::where('reference', 'ref_dup_999')->count());
    }

    public function test_renewal_without_metadata_finds_user_and_grants_credits()
    {
        config(['vedit.paystack_secret' => 'valid_secret']);

        $user = User::factory()->create(['email' => 'subscriber@example.com']);
        $plan = Plan::factory()->monthly()->create([
            'code' => 'monthly',
            'paystack_plan_code' => 'PLN_monthly_123',
            'credits' => 20,
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'paystack_customer_code' => 'CUS_subscriber_abc',
            'paystack_subscription_code' => 'SUB_xyz_1',
            'status' => 'active',
            'current_period_end' => now()->addDays(2),
        ]);

        // Webhook for recurring charge has NO metadata, only customer code & plan code
        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'ref_recurring_001',
                'amount' => 1500000,
                'plan' => [
                    'plan_code' => 'PLN_monthly_123',
                ],
                'customer' => [
                    'email' => 'subscriber@example.com',
                    'customer_code' => 'CUS_subscriber_abc',
                ],
            ],
        ];

        $response = $this->postWebhook($payload, 'valid_secret');
        $response->assertStatus(200);

        $this->assertEquals(20, $user->creditBalance());
        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'reference' => 'ref_recurring_001',
        ]);
    }

    public function test_subscription_disable_cancels_subscription()
    {
        config(['vedit.paystack_secret' => 'valid_secret']);

        $user = User::factory()->create();
        $plan = Plan::factory()->monthly()->create();

        $sub = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'paystack_subscription_code' => 'SUB_to_cancel_123',
            'status' => 'active',
        ]);

        $payload = [
            'event' => 'subscription.disable',
            'data' => [
                'subscription_code' => 'SUB_to_cancel_123',
            ],
        ];

        $response = $this->postWebhook($payload, 'valid_secret');
        $response->assertStatus(200);

        $sub->refresh();
        $this->assertEquals('cancelled', $sub->status);
    }
}
