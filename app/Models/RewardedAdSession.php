<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardedAdSession extends Model
{
    protected $table = 'rewarded_ad_sessions';
    protected $guarded = [];

    protected $casts = [
        'reward_amount' => 'integer',
        'expires_at' => 'datetime',
        'client_completed_at' => 'datetime',
        'verified_at' => 'datetime',
        'rewarded_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->hasOne(RewardedAdTransaction::class, 'reward_session_id');
    }
}
