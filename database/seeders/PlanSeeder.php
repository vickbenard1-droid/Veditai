<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    // PLACEHOLDER prices (in kobo). Work out your real cost per edit first, then set your own.
    public function run(): void
    {
        $plans = [
            ['code' => 'pack_5', 'name' => '5-edit pack (one-time)', 'type' => 'onetime', 'price_minor' => 500000, 'credits' => 5, 'paystack_plan_code' => null],
            ['code' => 'monthly', 'name' => 'Monthly', 'type' => 'monthly', 'price_minor' => 1500000, 'credits' => 20, 'paystack_plan_code' => env('PAYSTACK_PLAN_MONTHLY')],
            ['code' => 'yearly', 'name' => 'Yearly', 'type' => 'yearly', 'price_minor' => 15000000, 'credits' => 240, 'paystack_plan_code' => env('PAYSTACK_PLAN_YEARLY')],
        ];
        foreach ($plans as $p) {
            Plan::updateOrCreate(['code' => $p['code']], $p + ['currency' => 'NGN', 'active' => true]);
        }
    }
}
