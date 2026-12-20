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

    // Checks if the attempt came from a phone or tablet.
    public function getIsMobileAttribute(): bool
    {
        return (bool) preg_match('/Mobile|Android|iPhone|iPad/i', (string) $this->user_agent);
    }

    // Gets the browser and system used, e.g. "Chrome on Windows".
    public function getDeviceAttribute(): string
    {
        $find = function (array $names): ?string {
            foreach ($names as $pattern => $name) {
                if (preg_match("/$pattern/i", (string) $this->user_agent)) {
                    return $name;
                }
            }
            return null;
        };

        $browser = $find(['Edg' => 'Edge', 'OPR|Opera' => 'Opera', 'SamsungBrowser' => 'Samsung Internet',
            'Firefox|FxiOS' => 'Firefox', 'Chrome|CriOS' => 'Chrome', 'Safari' => 'Safari']);
        $system = $find(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android',
            'Windows' => 'Windows', 'Mac OS' => 'Mac', 'Linux' => 'Linux']);

        return implode(' on ', array_filter([$browser, $system])) ?: 'Unknown device';
    }

    // Gets the failed attempts of the last few hours.
    public static function recentFailures(int $hours = 24)
    {
        return static::where('successful', false)
            ->where('created_at', '>=', now()->subHours($hours))
            ->latest();
    }
}