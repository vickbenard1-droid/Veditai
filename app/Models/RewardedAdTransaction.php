<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardedAdTransaction extends Model
{
    protected $table = 'rewarded_ad_transactions';
    protected $guarded = [];

    protected $casts = [
        'reward_amount' => 'integer',
        'verified_at' => 'datetime',
        'rewarded_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function session()
    {
        return $this->belongsTo(RewardedAdSession::class, 'reward_session_id');
    }

    public function creditLedger()
    {
        return $this->belongsTo(CreditLedger::class, 'credit_ledger_id');
    }
}
