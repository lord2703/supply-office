<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Save as: app/Models/LoginAttempt.php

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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Convenience: failed attempts in the last N hours (for dashboards/reports). */
    public static function recentFailures(int $hours = 24)
    {
        return static::where('successful', false)
            ->where('created_at', '>=', now()->subHours($hours))
            ->latest();
    }
}