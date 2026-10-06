<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Department;
use App\Models\ItemRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // Invalid filter values show a validation error.
        $request->validate([
            'date_from'   => 'nullable|date',
            'date_to'     => 'nullable|date|after_or_equal:date_from',
            'status'      => 'nullable|string|max:50',
            'activity_id' => 'nullable|integer',
        ]);

        $uid        = Auth::id();
        $dateFrom   = $request->input('date_from');
        $dateTo     = $request->input('date_to');
        $status     = $request->input('status');
        $activityId = $request->input('activity_id');

        // Only this user's requests.
        $query = ItemRequest::where('requester_id', $uid)
            ->with(['inventoryItem', 'department', 'activity']);

        if ($dateFrom)   $query->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)     $query->whereDate('created_at', '<=', $dateTo);
        if ($status)     $query->where('status', $status);
        if ($activityId) $query->where('activity_id', $activityId);

        $requests = $query->latest()->get();

        $approvedRequests = $requests->where('status', 'approved');

        $summary = [
            'total'       => $requests->count(),
            'approved'    => $approvedRequests->count(),
            'pending'     => $requests->whereNotIn('status', ItemRequest::DECIDED_STATUSES)->count(),
            'disapproved' => $requests->whereIn('status', ['disapproved', 'cancelled'])->count(),

            // Approved quantity when set, otherwise the requested quantity.
            'total_qty'   => $approvedRequests->sum(
                fn($r) => $r->quantity_approved ?? $r->quantity_requested
            ),
        ];

        // Activity Designs for the filter dropdown.
        $activities = Activity::where('department_id', Department::ccisId())->orderBy('name')->get();

        return view('ccis.reports', compact(
            'requests', 'summary', 'dateFrom', 'dateTo', 'status', 'activityId', 'activities'
        ));
    }
}