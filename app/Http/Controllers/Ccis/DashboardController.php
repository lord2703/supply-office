<?php
// ── FILE 1: app/Http/Controllers/Ccis/DashboardController.php ──

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\ItemRequest;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $uid = Auth::id();

        $total       = ItemRequest::where('requester_id', $uid)->count();
        $pending     = ItemRequest::where('requester_id', $uid)->whereIn('status', ['pending','reviewing','partial_offered','partial_agreed'])->count();
        $approved    = ItemRequest::where('requester_id', $uid)->where('status', 'approved')->count();
        $disapproved = ItemRequest::where('requester_id', $uid)->whereIn('status', ['disapproved','cancelled'])->count();

        $recentRequests = ItemRequest::where('requester_id', $uid)
            ->with(['inventoryItem', 'messages'])
            ->latest()->limit(5)->get();

        $unreadNotifs = Notification::where('user_id', $uid)->where('is_read', false)->count();
        $notifications = Notification::where('user_id', $uid)->latest()->limit(5)->get();

        return view('ccis.dashboard', compact(
            'total', 'pending', 'approved', 'disapproved',
            'recentRequests', 'unreadNotifs', 'notifications'
        ));
    }
}
