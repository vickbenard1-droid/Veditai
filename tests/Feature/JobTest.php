<?php

namespace Tests\Feature;

use App\Models\CreditLedger;
use App\Models\EditJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobTest extends TestCase
{
    use RefreshDatabase;

    public function test_jobs_start_deducts_one_credit()
    {
        $user = User::factory()->create();
        CreditLedger::create(['user_id' => $user->id, 'delta' => 3, 'reason' => 'trial']);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/jobs/start');

        $response->assertStatus(200)
            ->assertJsonStructure(['job_id', 'credits'])
            ->assertJson(['credits' => 2]);

        $this->assertEquals(2, $user->creditBalance());
        $this->assertDatabaseHas('edit_jobs', [
            'user_id' => $user->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('credit_ledger', [
            'user_id' => $user->id,
            'delta' => -1,
            'reason' => 'job',
        ]);
    }

    public function test_jobs_start_returns_402_at_zero_credits()
    {
        $user = User::factory()->create();
        $this->assertEquals(0, $user->creditBalance());

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/jobs/start');

        $response->assertStatus(402);
        $this->assertEquals(0, EditJob::count());
    }

    public function test_finish_failed_refunds_exactly_once()
    {
        $user = User::factory()->create();
        CreditLedger::create(['user_id' => $user->id, 'delta' => 2, 'reason' => 'trial']);

        Sanctum::actingAs($user);

        $startRes = $this->postJson('/api/jobs/start');
        $jobId = $startRes->json('job_id');
        $this->assertEquals(1, $user->creditBalance());

        // Finish failed
        $finishRes = $this->postJson("/api/jobs/{$jobId}/finish", [
            'status' => 'failed',
            'reason' => 'ffmpeg rendering crashed',
        ]);

        $finishRes->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'refunded' => true,
                'credits' => 2,
            ]);

        $this->assertEquals(2, $user->creditBalance());
        $this->assertDatabaseHas('edit_jobs', [
            'id' => $jobId,
            'status' => 'failed',
            'refunded' => true,
            'fail_reason' => 'ffmpeg rendering crashed',
        ]);
    }

    public function test_no_refund_if_agent_finished_is_true()
    {
        $user = User::factory()->create();
        CreditLedger::create(['user_id' => $user->id, 'delta' => 2, 'reason' => 'trial']);

        Sanctum::actingAs($user);

        $startRes = $this->postJson('/api/jobs/start');
        $jobId = $startRes->json('job_id');

        $job = EditJob::find($jobId);
        $job->update(['agent_finished' => true]);

        $finishRes = $this->postJson("/api/jobs/{$jobId}/finish", [
            'status' => 'failed',
            'reason' => 'User unhappy with result',
        ]);

        $finishRes->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'refunded' => false,
                'credits' => 1,
            ]);

        $this->assertEquals(1, $user->creditBalance());
    }

    public function test_daily_refund_cap_enforced()
    {
        config(['vedit.max_refunds_per_day' => 2]);

        $user = User::factory()->create();
        CreditLedger::create(['user_id' => $user->id, 'delta' => 10, 'reason' => 'purchase']);

        Sanctum::actingAs($user);

        // Refund 1
        $res1 = $this->postJson('/api/jobs/start');
        $this->postJson("/api/jobs/{$res1->json('job_id')}/finish", ['status' => 'failed']);
        $this->assertEquals(10, $user->creditBalance());

        // Refund 2
        $res2 = $this->postJson('/api/jobs/start');
        $this->postJson("/api/jobs/{$res2->json('job_id')}/finish", ['status' => 'failed']);
        $this->assertEquals(10, $user->creditBalance());

        // 3rd attempt exceeds cap of 2 refunds per day
        $res3 = $this->postJson('/api/jobs/start');
        $finishRes3 = $this->postJson("/api/jobs/{$res3->json('job_id')}/finish", ['status' => 'failed']);

        $finishRes3->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'refunded' => false,
                'credits' => 9,
            ]);

        $this->assertEquals(9, $user->creditBalance());
    }

    public function test_closing_an_already_closed_job_never_refunds_again()
    {
        $user = User::factory()->create();
        CreditLedger::create(['user_id' => $user->id, 'delta' => 2, 'reason' => 'trial']);

        Sanctum::actingAs($user);

        $startRes = $this->postJson('/api/jobs/start');
        $jobId = $startRes->json('job_id');

        // Close once (refunded)
        $this->postJson("/api/jobs/{$jobId}/finish", ['status' => 'failed']);
        $this->assertEquals(2, $user->creditBalance());

        // Close second time
        $secondFinish = $this->postJson("/api/jobs/{$jobId}/finish", ['status' => 'failed']);

        $secondFinish->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'refunded' => false,
                'credits' => 2,
            ]);

        $this->assertEquals(2, $user->creditBalance());
    }
}
