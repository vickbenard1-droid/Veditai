<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmSegment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'system_type',
        'filter_rules',
    ];

    protected function casts(): array
    {
        return [
            'filter_rules' => 'array',
        ];
    }

    public function campaigns()
    {
        return $this->hasMany(CrmCampaign::class, 'target_segment_id');
    }
}
