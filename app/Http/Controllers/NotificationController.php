<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    // Unread count and the 10 latest notifications for the bell (current user only).
    public function fetch()
    {
        $notifications = Notification::where('user_id', Auth::id())
            ->latest()
            ->limit(10)
            ->get();

        // Unread count across all of them, not only the 10 shown.
        $unread = Notification::where('user_id', Auth::id())->where('is_read', false)->count();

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

    public function markRead(Notification $notification)
    {
        if ((int) $notification->user_id === (int) Auth::id()) {
            $notification->update(['is_read' => true]);
        }
        return response()->json(['success' => true]);
    }

    public function markAllRead()
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }
}
