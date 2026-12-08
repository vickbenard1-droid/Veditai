<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transcript extends Model
{
    protected $fillable = [
        'media_file_id',
        'user_id',
        'language',
        'provider',
        'full_text',
        'segments_json',
        'speakers_json',
        'style_preset',
        'style_config_json',
        'srt_path',
        'vtt_path',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'segments_json' => 'array',
            'speakers_json' => 'array',
            'style_config_json' => 'array',
        ];
    }

    public function mediaFile()
    {
        return $this->belongsTo(MediaFile::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
