<?php

namespace Tests\Feature;

use App\Models\CreditLedger;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_gives_trial_credits()
    {
        config(['vedit.trial_credits' => 3]);

        $response = $this->postJson('/api/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'secret1234',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['token', 'credits'])
            ->assertJson(['credits' => 3]);

        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
        $user = User::where('email', 'john@example.com')->first();
        $this->assertEquals(3, $user->creditBalance());
        $this->assertDatabaseHas('credit_ledger', [
            'user_id' => $user->id,
            'delta' => 3,
            'reason' => 'trial',
        ]);
    }

    public function test_login_works_with_correct_credentials()
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);
        CreditLedger::create(['user_id' => $user->id, 'delta' => 5, 'reason' => 'grant']);

        $response = $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'credits'])
            ->assertJson(['credits' => 5]);
    }

    public function test_wrong_password_is_rejected()
    {
        User::factory()->create([
            'email' => 'wrongpass@example.com',
            'password' => 'correctpassword',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'wrongpass@example.com',
            'password' => 'badpassword',
        ]);

        // Wrong password rejected (current code returns 422)
        $this->assertTrue(in_array($response->status(), [401, 422]));
    }
}
