<?php

namespace App\Http\Controllers;

use App\Models\CreditLedger;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SystemSetting;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    // Returns a Paystack payment page URL. The desktop app opens it in the browser.
    public function create(Request $r)
    {
        $d = $r->validate(['plan_code' => 'required|string']);
        $plan = Plan::where('code', $d['plan_code'])->where('active', true)->firstOrFail();
        $user = $r->user();

        $secretKey = SystemSetting::get('paystack_secret_key', config('vedit.paystack_secret'));
        if (empty($secretKey)) {
            return response()->json(['message' => 'Payment gateway is not configured yet.'], 503);
        }

        $callback = url('/studio');

        $payload = [
            'email' => $user->email,
            'amount' => $plan->price_minor,
            'currency' => $plan->currency,
            'reference' => 'vd_' . Str::lower(Str::random(20)),
            'callback_url' => $callback,
            'metadata' => ['user_id' => $user->id, 'plan_code' => $plan->code],
        ];
        if ($plan->type !== 'onetime' && $plan->paystack_plan_code) {
            $payload['plan'] = $plan->paystack_plan_code; // Paystack then bills it on repeat
        }

        $res = Http::withToken($secretKey)
            ->timeout(20)
            ->post('https://api.paystack.co/transaction/initialize', $payload);

        if (!$res->ok() || !$res->json('status')) {
            $errMsg = $res->json('message') ?: 'Could not start payment';
            return response()->json(['message' => 'Could not start payment: ' . $errMsg], 502);
        }
        return response()->json(['checkout_url' => $res->json('data.authorization_url')]);
    }

    /**
     * Server-side idempotent verification when Paystack redirects back to /studio?reference=...
     */
    public function verify(Request $r)
    {
        $reference = trim((string) $r->query('reference', ''));
        if ($reference === '') {
            return response()->json(['message' => 'Missing payment reference.'], 422);
        }

        $user = $r->user();
        if (Payment::where('reference', $reference)->exists()) {
            return response()->json([
                'verified' => true,
                'already_processed' => true,
                'credits' => $user->creditBalance(),
                'message' => 'Payment already verified and credited.',
            ]);
        }

        $secretKey = SystemSetting::get('paystack_secret_key', config('vedit.paystack_secret'));
        if (empty($secretKey)) {
            return response()->json(['message' => 'Payment gateway is not configured.'], 503);
        }

        $res = Http::withToken($secretKey)
            ->timeout(20)
            ->get('https://api.paystack.co/transaction/verify/' . urlencode($reference));

        if (!$res->ok() || !$res->json('status') || data_get($res->json(), 'data.status') !== 'success') {
            return response()->json(['verified' => false, 'message' => 'Payment not completed yet.'], 400);
        }

        $data = (array) $res->json('data', []);
        $planCode = data_get($data, 'metadata.plan_code');
        $plan = $planCode ? Plan::where('code', $planCode)->first() : null;

        if (!$plan) {
            return response()->json(['verified' => false, 'message' => 'Associated plan not found.'], 404);
        }

        try {
            DB::transaction(function () use ($user, $plan, $reference, $data) {
                if (Payment::where('reference', $reference)->exists()) {
                    return;
                }
                Payment::create([
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'reference' => $reference,
                    'amount_minor' => (int) data_get($data, 'amount', $plan->price_minor),
                ]);
                CreditLedger::create([
                    'user_id' => $user->id,
                    'delta' => $plan->credits,
                    'reason' => 'purchase:' . $plan->code,
                    'reference' => $reference,
                ]);
                if ($plan->type !== 'onetime') {
                    $end = $plan->type === 'yearly' ? now()->addYear() : now()->addMonth();
                    Subscription::updateOrCreate(
                        ['user_id' => $user->id, 'plan_id' => $plan->id],
                        [
                            'status' => 'active',
                            'current_period_end' => $end,
                            'paystack_customer_code' => data_get($data, 'customer.customer_code'),
                        ]
                    );
                }
            });
        } catch (QueryException $e) {
            // Duplicate reference from concurrent webhook: safe to ignore
        }

        return response()->json([
            'verified' => true,
            'credits_added' => $plan->credits,
            'credits' => $user->creditBalance(),
            'message' => "Payment verified! {$plan->credits} credits added to your account.",
        ]);
    }
}
