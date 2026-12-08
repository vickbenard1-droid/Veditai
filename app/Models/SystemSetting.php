<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'key',
        'value',
        'is_secret',
    ];

    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
        ];
    }

    public static function get(string $key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        if (!$setting) return $default;

        if ($setting->is_secret && !empty($setting->value)) {
            try {
                return Crypt::decryptString($setting->value);
            } catch (\Exception $e) {
                return $setting->value;
            }
        }

        return $setting->value;
    }

    public static function set(string $category, string $key, $value, bool $isSecret = false): self
    {
        $storedValue = $value;
        if ($isSecret && !empty($value)) {
            $storedValue = Crypt::encryptString($value);
        }

        return self::updateOrCreate(
            ['key' => $key],
            [
                'category' => $category,
                'value' => $storedValue,
                'is_secret' => $isSecret,
            ]
        );
    }
}
