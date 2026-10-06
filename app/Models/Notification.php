<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// User notification.
class Notification extends Model
{
    protected $fillable = [
        'user_id', 'type', 'title', 'message', 'link', 'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    // Gets the user.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Sends a notification to every active admin.
    public static function notifyAdmins(string $type, string $title, string $message, ?string $link = null): void
    {
        $admins = User::where('role', 'admin')->where('status', 'active')->get();
        foreach ($admins as $admin) {
            self::create([
                'user_id' => $admin->id,
                'type'    => $type,
                'title'   => $title,
                'message' => $message,
                'link'    => $link,
            ]);
        }
    }

    // Sends a notification to one user.
    public static function notifyUser(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        self::create([
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
            'link'    => $link,
        ]);
    }

    // Marks a user's chat notifications for a request as read.
    public static function markChatRead(int $userId, ItemRequest $req): void
    {
        self::where('user_id', $userId)
            ->where('is_read', false)
            ->where('title', 'like', 'New Message from%')
            ->where(function ($q) use ($req) {
                $q->where('message', 'like', '%(' . $req->pr_no . ')%')
                  ->orWhere('message', 'like', '%"' . $req->item_description . '".');
            })
            ->update(['is_read' => true]);
    }

    // Gets the icon of the notification type.
    public function getIconAttribute(): string
    {
        return match($this->type) {
            'pr_submitted'  => 'fas fa-file-invoice',
            'pr_approved'   => 'fas fa-circle-check',
            'pr_rejected'   => 'fas fa-circle-xmark',
            'po_processing' => 'fas fa-gear',
            'po_delivered'  => 'fas fa-truck',
            default         => 'fas fa-bell',
        };
    }

    // Gets the color of the notification type.
    public function getColorAttribute(): string
    {
        return match($this->type) {
            'pr_submitted'  => '#3B82F6',
            'pr_approved'   => '#22C55E',
            'pr_rejected'   => '#EF4444',
            'po_processing' => '#1D4ED8',
            'po_delivered'  => '#16A34A',
            default         => '#F5C518',
        };
    }
}