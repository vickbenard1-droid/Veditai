<?php

namespace Tests\Feature;

use App\Models\CreditLedger;
use App\Models\EditJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CloseStaleJobsTest extends TestCase
{
    use RefreshDatabase;

    public function test_closes_and_refunds_old_open_jobs()
    {
        config([
            'vedit.stale_job_minutes' => 60,
            'vedit.max_refunds_per_day' => 5,
        ]);

        $user = User::factory()->create();
        CreditLedger::create(['user_id' => $user->id, 'delta' => 1, 'reason' => 'grant']);

        // Stale open job: created and updated 2 hours ago
        $staleJob = EditJob::factory()->create([
            'user_id' => $user->id,
            'status' => 'open',
            'agent_finished' => false,
            'refunded' => false,
            'created_at' => Carbon::now()->subHours(2),
            'updated_at' => Carbon::now()->subHours(2),
        ]);

        // Recent open job: updated 10 minutes ago
        $recentJob = EditJob::factory()->create([
            'user_id' => $user->id,
            'status' => 'open',
            'agent_finished' => false,
            'refunded' => false,
            'created_at' => Carbon::now()->subMinutes(10),
            'updated_at' => Carbon::now()->subMinutes(10),
        ]);

        $this->artisan('vedit:close-stale-jobs')
            ->expectsOutput('Closed 1 stale job(s).')
            ->assertExitCode(0);

        $staleJob->refresh();
        $this->assertEquals('failed', $staleJob->status);
        $this->assertTrue($staleJob->refunded);
        $this->assertEquals('stale: app did not report back', $staleJob->fail_reason);

        // Recent job must remain untouched
        $recentJob->refresh();
        $this->assertEquals('open', $recentJob->status);
        $this->assertFalse($recentJob->refunded);

        // Credit balance should have received 1 refund
        $this->assertEquals(2, $user->creditBalance());
    }
}
