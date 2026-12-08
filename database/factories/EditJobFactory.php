<?php

namespace Database\Factories;

use App\Models\EditJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditJob>
 */
class EditJobFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'        => User::factory(),
            'status'         => 'open',
            'steps'          => 0,
            'agent_finished' => false,
            'refunded'       => false,
            'fail_reason'    => null,
        ];
    }

    public function open(): static   { return $this->state(['status' => 'open']); }
    public function done(): static   { return $this->state(['status' => 'done']); }
    public function failed(): static { return $this->state(['status' => 'failed']); }
}
