<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// User account.
class User extends Authenticatable
{
    use HasFactory, Notifiable;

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
        'password'     => 'hashed',
        'tour_seen_at' => 'datetime',
    ];

    // Checks if the user is an admin.
    public function isAdmin(): bool  { return $this->role === 'admin'; }
    // Checks if the user is a CCIS user.
    public function isCcis(): bool   { return $this->role === 'ccis'; }
    // Checks if the account is active.
    public function isActive(): bool { return $this->status === 'active'; }

    // Gets the user's Purchase Requests.
    public function itemRequests()
    {
        return $this->hasMany(ItemRequest::class, 'requester_id');
    }

    // Gets the user's notifications.
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}