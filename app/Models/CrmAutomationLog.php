<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmAutomationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'automation_id',
        'recipient_email',
        'trigger_event',
        'action_taken',
        'status',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    public function automation()
    {
        return $this->belongsTo(CrmAutomation::class);
    }
}
