<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoAnalysis extends Model
{
    protected $fillable = [
        'media_file_id',
        'user_id',
        'duration',
        'width',
        'height',
        'fps',
        'video_codec',
        'audio_codec',
        'bitrate',
        'scenes_json',
        'silences_json',
        'black_frames_json',
        'speech_segments_json',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'scenes_json' => 'array',
            'silences_json' => 'array',
            'black_frames_json' => 'array',
            'speech_segments_json' => 'array',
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
