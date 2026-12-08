<?php

namespace App\Console\Commands;

use App\Models\EditJob;
use Illuminate\Console\Command;

class CloseStaleJobs extends Command
{
    protected $signature = 'vedit:close-stale-jobs';
    protected $description = 'Close jobs the app never reported on (crash, power cut) and refund them';

    public function handle(): int
    {
        $count = 0;
        EditJob::where('status', 'open')
            ->where('updated_at', '<', now()->subMinutes(config('vedit.stale_job_minutes')))
            ->each(function (EditJob $job) use (&$count) {
                $job->close('failed', 'stale: app did not report back');
                $count++;
            });
        $this->info("Closed {$count} stale job(s).");
        return self::SUCCESS;
    }
}
