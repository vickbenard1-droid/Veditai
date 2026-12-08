<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'status'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function creditBalance(): int
    {
        return (int) CreditLedger::where('user_id', $this->id)->sum('delta');
    }

    public function subscriptions() { return $this->hasMany(Subscription::class); }
    public function projects() { return $this->hasMany(Project::class); }
    public function mediaFiles() { return $this->hasMany(MediaFile::class); }
    public function editJobs() { return $this->hasMany(EditJob::class); }
    public function payments() { return $this->hasMany(Payment::class); }
}
