<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

// Activity log entry.
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'user_name', 'role', 'action', 'status', 'subject',
        'description', 'ip_address', 'user_agent',
    ];

    // Gets the user who did the action.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Saves an activity log entry.
    public static function record(string $action, ?string $description = null, ?string $subject = null,
                                  string $status = 'success', ?User $user = null): self
    {
        $user ??= Auth::user();
        $request = request();

        return static::create([
            'user_id'     => $user?->id,
            'user_name'   => $user?->name,
            'role'        => $user?->role,
            'action'      => Str::limit($action, 120, ''),
            'status'      => $status,
            'subject'     => $subject ? Str::limit($subject, 255, '') : null,
            'description' => $description ? Str::limit($description, 2000) : null,
            'ip_address'  => $request?->ip(),
            'user_agent'  => $request ? Str::limit((string) $request->userAgent(), 255, '') : null,
        ]);
    }

    // Turns the action name into a readable label.
    public function getActionLabelAttribute(): string
    {
        $words = Str::of($this->action)
            ->replaceMatches('/^(admin|ccis)\./', '')
            ->replace(['.', '-', '_'], ' ')
            ->explode(' ')
            ->map(fn ($w) => in_array($w, ['po', 'pr', 'iar', 'ris', 'pdf', 'ccis'], true) ? strtoupper($w) : $w);

        return ucfirst($words->implode(' '));
    }
}
