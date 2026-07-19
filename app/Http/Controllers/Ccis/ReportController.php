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
    private function departmentId(): ?int
    {
        return Auth::user()->department_id
            ?? Department::where('name', 'CCIS')->value('id');
    }

    public function index(Request $request)
    {
        // Validate filters so garbage URL input (?date_from=banana)
        // shows a clean validation error instead of a 500 page.
        $request->validate([
            'date_from'   => 'nullable|date',
            'date_to'     => 'nullable|date|after_or_equal:date_from',
            'status'      => 'nullable|string|max:50',
            'activity_id' => 'nullable|integer',
        ]);

        $uid        = Auth::id();
        $dateFrom   = $request->get('date_from');
        $dateTo     = $request->get('date_to');
        $status     = $request->get('status');
        $activityId = $request->get('activity_id');

        // Base scope: ONLY this user's requests. All filters below can
        // only narrow within that — never widen it.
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
            'pending'     => $requests->whereIn('status', ['pending', 'partial_offered'])->count(),
            'disapproved' => $requests->whereIn('status', ['disapproved', 'cancelled'])->count(),

            // Per-request fallback: use the approved quantity when the
            // admin set one (e.g. partial), otherwise the requested
            // quantity. (The old `sum() ?? sum()` never fell back,
            // because sum() returns 0, not null.)
            'total_qty'   => $approvedRequests->sum(
                fn($r) => $r->quantity_approved ?? $r->quantity_requested
            ),
        ];

        // For the Activity filter dropdown — every Activity Design this department has created.
        $activities = Activity::where('department_id', $this->departmentId())->orderBy('name')->get();

        return view('ccis.reports', compact(
            'requests', 'summary', 'dateFrom', 'dateTo', 'status', 'activityId', 'activities'
        ));
    }
}