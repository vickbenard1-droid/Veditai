<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'objective',
        'subject',
        'preview_text',
        'template_id',
        'target_segment_id',
        'html_content',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'scheduled_at',
        'sent_at',
        'recipient_count',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    public function template()
    {
        return $this->belongsTo(CrmEmailTemplate::class, 'template_id');
    }

    public function segment()
    {
        return $this->belongsTo(CrmSegment::class, 'target_segment_id');
    }

    public function recipients()
    {
        return $this->hasMany(CrmCampaignRecipient::class, 'campaign_id');
    }
}
