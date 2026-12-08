<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_initializes_paystack_transaction_for_onetime_plan()
    {
        config([
            'vedit.paystack_secret' => 'sk_test_mock_secret',
            'vedit.paystack_callback_url' => 'https://example.com/thanks',
        ]);

        $user = User::factory()->create(['email' => 'buyer@example.com']);
        $plan = Plan::factory()->create([
            'code' => 'pack_5',
            'name' => '5-edit pack',
            'type' => 'onetime',
            'price_minor' => 500000,
            'currency' => 'NGN',
            'active' => true,
        ]);

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'message' => 'Authorization URL created',
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/access_code_123',
                    'access_code' => 'access_code_123',
                    'reference' => 'vd_mock_ref',
                ],
            ], 200),
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/checkout', ['plan_code' => 'pack_5']);

        $response->assertStatus(200)
            ->assertJson(['checkout_url' => 'https://checkout.paystack.com/access_code_123']);

        Http::assertSent(function ($request) use ($user, $plan) {
            return $request->url() === 'https://api.paystack.co/transaction/initialize'
                && $request['email'] === $user->email
                && $request['amount'] === $plan->price_minor
                && $request['metadata']['user_id'] === $user->id
                && $request['metadata']['plan_code'] === 'pack_5'
                && !isset($request['plan']);
        });
    }

    public function test_checkout_includes_plan_code_for_recurring_plan()
    {
        config([
            'vedit.paystack_secret' => 'sk_test_mock_secret',
            'vedit.paystack_callback_url' => 'https://example.com/thanks',
        ]);

        $user = User::factory()->create(['email' => 'subscriber@example.com']);
        $plan = Plan::factory()->monthly()->create([
            'code' => 'monthly',
            'paystack_plan_code' => 'PLN_monthly_xyz',
            'active' => true,
        ]);

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/sub_code_456',
                ],
            ], 200),
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/checkout', ['plan_code' => 'monthly']);

        $response->assertStatus(200)
            ->assertJson(['checkout_url' => 'https://checkout.paystack.com/sub_code_456']);

        Http::assertSent(function ($request) {
            return $request['plan'] === 'PLN_monthly_xyz';
        });
    }

    public function test_checkout_returns_502_if_paystack_fails()
    {
        config(['vedit.paystack_secret' => 'sk_test_mock_secret']);

        $user = User::factory()->create();
        Plan::factory()->create(['code' => 'pack_5', 'active' => true]);

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => false,
                'message' => 'Paystack service unavailable',
            ], 500),
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/checkout', ['plan_code' => 'pack_5']);
        $response->assertStatus(502);
    }
}
