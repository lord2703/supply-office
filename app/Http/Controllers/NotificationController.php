<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// User notifications.
class NotificationController extends Controller
{
    // Returns the unread count and the latest notifications.
    public function fetch()
    {
        $notifications = Notification::where('user_id', Auth::id())
            ->latest()
            ->limit(10)
            ->get();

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

    // Shows all notifications.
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

    // Marks a notification as read and opens its page.
    public function open(Notification $notification)
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 404);

        $notification->update(['is_read' => true]);

        $link = (string) $notification->link;
        return redirect(preg_match('#^/(?!/)#', $link) ? $link : route('notifications.index'));
    }

    // Marks a notification as read.
    public function markRead(Notification $notification)
    {
        if ((int) $notification->user_id === (int) Auth::id()) {
            $notification->update(['is_read' => true]);
        }
        return response()->json(['success' => true]);
    }

    // Marks all notifications as read.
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
