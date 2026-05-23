<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    // ── Role Helpers ──────────────────────────────────
    public function isAdmin(): bool  { return $this->role === 'admin'; }
    public function isPpmp(): bool   { return $this->role === 'ppmp'; }
    public function isCcis(): bool   { return $this->role === 'ccis'; }
    public function isActive(): bool { return $this->status === 'active'; }

    // ── Relationships ─────────────────────────────────
    public function itemRequests()
    {
        return $this->hasMany(ItemRequest::class, 'requester_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}