<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditJob extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $casts = [
        'agent_finished' => 'boolean',
        'refunded' => 'boolean',
        'credits_charged' => 'integer',
        'edit_plan' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Closes the job exactly once. A failed job gets its 1 credit back unless:
     *  - the AI already reached its "finish" step (so the user can't claim a refund on a finished edit), or
     *  - the user has hit the daily refund limit (stops abuse).
     * Returns true if a refund was given.
     */
    public function close(string $status, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($status, $reason) {
            $job = static::whereKey($this->id)->lockForUpdate()->first();
            if (!$job || $job->status !== 'open') {
                return false; // already closed: never refund twice
            }

            $refund = false;
            if ($status === 'failed' && !$job->agent_finished) {
                $recent = static::where('user_id', $job->user_id)
                    ->where('refunded', true)
                    ->where('updated_at', '>=', now()->subDay())
                    ->count();
                $refund = $recent < config('vedit.max_refunds_per_day');
            }

            $job->update([
                'status' => $status,
                'refunded' => $refund,
                'fail_reason' => ($status === 'failed' && $reason) ? mb_substr($reason, 0, 250) : null,
            ]);

            if ($refund) {
                $refundAmount = $job->credits_charged ?? (int) config('vedit.credits_per_edit', 3);
                CreditLedger::create([
                    'user_id' => $job->user_id, 'delta' => $refundAmount,
                    'reason' => 'refund', 'reference' => (string) $job->id,
                ]);
            }
            $this->refresh();
            return $refund;
        });
    }
}
