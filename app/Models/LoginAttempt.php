<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Sign-in attempt.
class LoginAttempt extends Model
{
    protected $fillable = [
        'username', 'user_id', 'ip_address', 'user_agent',
        'successful', 'locked_out',
    ];

    protected $casts = [
        'successful' => 'boolean',
        'locked_out' => 'boolean',
    ];

    // Gets the user.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Gets the failed attempts of the last few hours.
    public static function recentFailures(int $hours = 24)
    {
        return static::where('successful', false)
            ->where('created_at', '>=', now()->subHours($hours))
            ->latest();
    }
}