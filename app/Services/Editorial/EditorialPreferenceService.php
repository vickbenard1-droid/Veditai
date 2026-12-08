<?php

namespace App\Services\Editorial;

use Illuminate\Support\Facades\DB;

class EditorialPreferenceService
{
    public const ALLOWED_KEYS = [
        'preferred_profile',
        'cut_intensity',
        'caption_style',
        'graphics_style',
        'music_mood',
        'color_preset',
        'aspect_ratio',
    ];

    public function getForUser(int $userId): ?array
    {
        $row = DB::table('user_editorial_preferences')->where('user_id', $userId)->first();
        if (!$row) {
            return null;
        }
        return [
            'user_id' => (int) $row->user_id,
            'preferred_profile' => $row->preferred_profile,
            'cut_intensity' => $row->cut_intensity,
            'caption_style' => $row->caption_style,
            'graphics_style' => $row->graphics_style,
            'music_mood' => $row->music_mood,
            'color_preset' => $row->color_preset,
            'aspect_ratio' => $row->aspect_ratio,
            'confidence' => (float) $row->confidence,
            'source' => $row->source,
            'updated_at' => $row->updated_at,
        ];
    }

    public function saveForUser(int $userId, array $prefs, string $source = 'explicit_setting', float $confidence = 1.0): array
    {
        $filtered = array_intersect_key($prefs, array_flip(self::ALLOWED_KEYS));
        $now = now('UTC');

        $existing = DB::table('user_editorial_preferences')->where('user_id', $userId)->first();
        if ($existing) {
            DB::table('user_editorial_preferences')
                ->where('user_id', $userId)
                ->update(array_merge($filtered, [
                    'source' => $source,
                    'confidence' => $confidence,
                    'updated_at' => $now,
                ]));
        } else {
            DB::table('user_editorial_preferences')->insert(array_merge($filtered, [
                'user_id' => $userId,
                'source' => $source,
                'confidence' => $confidence,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        return $this->getForUser($userId);
    }

    public function resetForUser(int $userId): bool
    {
        return DB::table('user_editorial_preferences')->where('user_id', $userId)->delete() > 0;
    }
}
