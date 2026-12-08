<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmLead extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'assigned_to',
        'first_name',
        'last_name',
        'email',
        'phone',
        'company',
        'stage',
        'source',
        'notes',
        'marketing_consent',
        'consent_date',
    ];

    protected function casts(): array
    {
        return [
            'marketing_consent' => 'boolean',
            'consent_date' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignee()
    {
        return $this->belongsTo(Admin::class, 'assigned_to');
    }

    public function tags()
    {
        return $this->belongsToMany(CrmTag::class, 'crm_lead_tags', 'lead_id', 'tag_id');
    }
}
