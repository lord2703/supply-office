<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Setting;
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

    // Every notification of the current user, newest first.
    public function index()
    {
        $user = Auth::user();

        $notifications = Notification::where('user_id', $user->id)
            ->latest()->latest('id')
            ->paginate(Setting::perPage());

        $unread = Notification::where('user_id', $user->id)->where('is_read', false)->count();

        return view($user->role === 'admin' ? 'admin.notifications' : 'ccis.notifications',
            compact('notifications', 'unread'));
    }

    // Mark one as read and open its page (only links inside this app).
    public function open(Notification $notification)
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 404);

        $notification->update(['is_read' => true]);

        $link = (string) $notification->link;
        return redirect(preg_match('#^/(?!/)#', $link) ? $link : route('notifications.index'));
    }

    public function markRead(Notification $notification)
    {
        if ((int) $notification->user_id === (int) Auth::id()) {
            $notification->update(['is_read' => true]);
        }
        return response()->json(['success' => true]);
    }

    public function markAllRead(Request $request)
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : back()->with('success', 'All notifications marked as read.');
    }
}
