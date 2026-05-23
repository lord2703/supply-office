<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    // Return unread count + recent notifications as JSON (for topbar bell)
    public function fetch()
    {
        $notifications = Notification::where('user_id', Auth::id())
            ->latest()
            ->limit(10)
            ->get();

        $unread = $notifications->where('is_read', false)->count();

        return response()->json([
            'unread'        => $unread,
            'notifications' => $notifications->map(fn($n) => [
                'id'         => $n->id,
                'type'       => $n->type,
                'title'      => $n->title,
                'message'    => $n->message,
                'link'       => $n->link,
                'is_read'    => $n->is_read,
                'icon'       => $n->icon,
                'color'      => $n->color,
                'time'       => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    // Mark a single notification as read
    public function markRead(Notification $notification)
    {
        if ($notification->user_id === Auth::id()) {
            $notification->update(['is_read' => true]);
        }
        return response()->json(['success' => true]);
    }

    // Mark all notifications as read
    public function markAllRead()
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }
}