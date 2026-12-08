<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmAutomation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trigger_type',
        'is_active',
        'is_routine',
        'template_id',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_routine' => 'boolean',
            'config' => 'array',
        ];
    }

    public function template()
    {
        return $this->belongsTo(CrmEmailTemplate::class, 'template_id');
    }

    public function logs()
    {
        return $this->hasMany(CrmAutomationLog::class, 'automation_id');
    }
}
