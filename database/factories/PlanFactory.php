<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code'               => fake()->unique()->slug(2),
            'name'               => fake()->words(3, true),
            'type'               => 'onetime',
            'price_minor'        => 500000,
            'currency'           => 'NGN',
            'credits'            => 5,
            'paystack_plan_code' => null,
            'active'             => true,
        ];
    }

    public function monthly(): static
    {
        return $this->state(['type' => 'monthly', 'credits' => 20, 'price_minor' => 1500000,
                             'paystack_plan_code' => 'PLN_test_monthly']);
    }

    public function yearly(): static
    {
        return $this->state(['type' => 'yearly', 'credits' => 240, 'price_minor' => 15000000,
                             'paystack_plan_code' => 'PLN_test_yearly']);
    }
}
