<?php

namespace App\Http\Controllers;

use App\Models\CreditLedger;
use App\Models\EditJob;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JobController extends Controller
{
    // One edit job = 3 credits (configurable via vedit.credits_per_edit).
    public function start(Request $r)
    {
        $cost = (int) config('vedit.credits_per_edit', 3);

        $job = DB::transaction(function () use ($r, $cost) {
            User::whereKey($r->user()->id)->lockForUpdate()->first(); // blocks double-spend
            if ($r->user()->creditBalance() < $cost) {
                return null;
            }
            $job = EditJob::create(['user_id' => $r->user()->id]);
            CreditLedger::create(['user_id' => $r->user()->id, 'delta' => -$cost, 'reason' => 'job', 'reference' => (string) $job->id]);
            return $job;
        });

        if (!$job) {
            return response()->json(['message' => "Insufficient credits. Each AI video edit costs {$cost} credits. Please buy a plan."], 402);
        }
        return response()->json(['job_id' => $job->id, 'credits_charged' => $cost, 'credits' => $r->user()->creditBalance()]);
    }

    // The app reports done/failed. Failed jobs are refunded automatically (see EditJob::close).
    public function finish(Request $r, EditJob $job)
    {
        abort_unless($job->user_id === $r->user()->id, 403);
        $d = $r->validate(['status' => 'required|in:done,failed', 'reason' => 'nullable|string|max:300']);
        $refunded = $job->close($d['status'], $d['reason'] ?? null);
        return response()->json(['ok' => true, 'refunded' => $refunded, 'credits' => $r->user()->creditBalance()]);
    }
}
