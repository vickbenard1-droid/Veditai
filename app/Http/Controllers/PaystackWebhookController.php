<?php

namespace App\Http\Controllers;

use App\Models\CreditLedger;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaystackWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $secretKey = (string) SystemSetting::get('paystack_secret_key', config('vedit.paystack_secret'));
        $expected = hash_hmac('sha512', $request->getContent(), $secretKey);
        if (!hash_equals($expected, (string) $request->header('x-paystack-signature'))) {
            return response('Invalid signature', 401);
        }

        $data = $request->input('data', []);
        match ($request->input('event')) {
            'charge.success' => $this->chargeSuccess($data),
            'subscription.create' => $this->subscriptionCreate($data),
            'subscription.disable', 'subscription.not_renew' => $this->subscriptionEnd($data),
            default => null,
        };

        return response()->json(['ok' => true]); // always 200 so Paystack stops retrying
    }

    private function findUser(array $data): ?User
    {
        if ($id = data_get($data, 'metadata.user_id')) {
            return User::find($id);
        }
        if ($code = data_get($data, 'customer.customer_code')) {
            $sub = Subscription::where('paystack_customer_code', $code)->first();
            if ($sub) {
                return User::find($sub->user_id);
            }
        }
        return User::where('email', data_get($data, 'customer.email'))->first();
    }

    private function findPlan(array $data): ?Plan
    {
        if ($code = data_get($data, 'metadata.plan_code')) {
            return Plan::where('code', $code)->first();
        }
        if ($pc = data_get($data, 'plan.plan_code')) {
            return Plan::where('paystack_plan_code', $pc)->first();
        }
        return null;
    }

    private function chargeSuccess(array $data): void
    {
        $reference = data_get($data, 'reference');
        if (!$reference || Payment::where('reference', $reference)->exists()) {
            return; // already processed
        }
        $user = $this->findUser($data);
        $plan = $this->findPlan($data);
        if (!$user || !$plan) {
            return;
        }

        try {
            DB::transaction(function () use ($user, $plan, $reference, $data) {
                Payment::create([
                    'user_id' => $user->id, 'plan_id' => $plan->id, 'reference' => $reference,
                    'amount_minor' => (int) data_get($data, 'amount', 0),
                ]);
                CreditLedger::create([
                    'user_id' => $user->id, 'delta' => $plan->credits,
                    'reason' => 'purchase:' . $plan->code, 'reference' => $reference,
                ]);
                if ($plan->type !== 'onetime') {
                    $end = $plan->type === 'yearly' ? now()->addYear() : now()->addMonth();
                    Subscription::updateOrCreate(
                        ['user_id' => $user->id, 'plan_id' => $plan->id],
                        ['status' => 'active', 'current_period_end' => $end,
                         'paystack_customer_code' => data_get($data, 'customer.customer_code')]
                    );
                }
            });
        } catch (QueryException $e) {
            // duplicate reference from a simultaneous webhook: safe to ignore
        }
    }

    private function subscriptionCreate(array $data): void
    {
        $user = User::where('email', data_get($data, 'customer.email'))->first();
        $plan = Plan::where('paystack_plan_code', data_get($data, 'plan.plan_code'))->first();
        if (!$user || !$plan) {
            return;
        }
        Subscription::updateOrCreate(
            ['user_id' => $user->id, 'plan_id' => $plan->id],
            ['status' => 'active',
             'paystack_subscription_code' => data_get($data, 'subscription_code'),
             'paystack_customer_code' => data_get($data, 'customer.customer_code')]
        );
    }

    private function subscriptionEnd(array $data): void
    {
        Subscription::where('paystack_subscription_code', data_get($data, 'subscription_code'))
            ->update(['status' => 'cancelled']);
    }
}
