<?php

namespace Tests\Feature;

use App\Models\EditJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgentTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_step_returns_404_for_wrong_users_job()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $job = EditJob::factory()->create([
            'user_id' => $user1->id,
            'status' => 'open',
        ]);

        Sanctum::actingAs($user2);

        $response = $this->postJson('/api/agent/step', [
            'job_id' => $job->id,
            'system' => 'Instructions',
            'messages' => [['role' => 'user', 'content' => 'Edit video']],
        ]);

        $response->assertStatus(404);
    }

    public function test_agent_step_returns_429_on_step_limit()
    {
        config(['vedit.max_steps_per_job' => 5]);

        $user = User::factory()->create();
        $job = EditJob::factory()->create([
            'user_id' => $user->id,
            'status' => 'open',
            'steps' => 5,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/agent/step', [
            'job_id' => $job->id,
            'system' => 'Instructions',
            'messages' => [['role' => 'user', 'content' => 'Next step']],
        ]);

        $response->assertStatus(429);
    }

    public function test_marks_agent_finished_when_ai_returns_tool_use_finish()
    {
        $user = User::factory()->create();
        $job = EditJob::factory()->create([
            'user_id' => $user->id,
            'status' => 'open',
            'steps' => 0,
            'agent_finished' => false,
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::response([
                'id' => 'msg_123',
                'type' => 'message',
                'role' => 'assistant',
                'content' => [
                    [
                        'type' => 'tool_use',
                        'id' => 'tool_123',
                        'name' => 'finish',
                        'input' => ['summary' => 'Finished editing.'],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson('/api/agent/step', [
            'job_id' => $job->id,
            'system' => 'System prompt',
            'messages' => [['role' => 'user', 'content' => 'Finalize video']],
        ]);

        $response->assertStatus(200);

        $job->refresh();
        $this->assertTrue($job->agent_finished);
        $this->assertEquals(1, $job->steps);
    }
}
