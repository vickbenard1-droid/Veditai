<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectExport extends Model
{
    protected $fillable = [
        'project_id',
        'user_id',
        'edit_job_id',
        'preset',
        'aspect_ratio',
        'width',
        'height',
        'file_path',
        'file_size',
        'duration',
        'subtitle_srt_path',
        'subtitle_vtt_path',
        'edit_plan_json',
        'publishing_meta_json',
        'status',
        'progress_percent',
        'current_stage',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'edit_plan_json' => 'array',
            'publishing_meta_json' => 'array',
        ];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
