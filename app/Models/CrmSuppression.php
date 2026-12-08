<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmSuppression extends Model
{
    use HasFactory;

    protected $fillable = [
        'email',
        'reason',
    ];

    public static function isSuppressed(string $email): bool
    {
        return self::where('email', strtolower(trim($email)))->exists();
    }
}
