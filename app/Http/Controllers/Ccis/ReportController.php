<?php
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ── FILE 3: app/Http/Controllers/Ccis/ReportController.php ──

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\ItemRequest; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $uid      = Auth::id();
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');
        $status   = $request->get('status');

        $query = ItemRequest::where('requester_id', $uid)->with(['inventoryItem','department']);

        if ($dateFrom) $query->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)   $query->whereDate('created_at', '<=', $dateTo);
        if ($status)   $query->where('status', $status);

        $requests = $query->latest()->get();

        $summary = [
            'total'       => $requests->count(),
            'approved'    => $requests->where('status', 'approved')->count(),
            'pending'     => $requests->whereIn('status', ['pending','reviewing','partial_offered'])->count(),
            'disapproved' => $requests->whereIn('status', ['disapproved','cancelled'])->count(),
            'total_qty'   => $requests->where('status', 'approved')->sum('quantity_approved') ??
                             $requests->where('status', 'approved')->sum('quantity_requested'),
        ];

        return view('ccis.reports', compact('requests', 'summary', 'dateFrom', 'dateTo', 'status'));
    }
}