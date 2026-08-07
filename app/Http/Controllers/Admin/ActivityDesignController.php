<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ItemRequest;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Save as: app/Http/Controllers/Admin/ActivityDesignController.php
// Supply Office review of Activity Design proposals from departments.

class ActivityDesignController extends Controller
{
    public function index()
    {
        $activities = Activity::with(['department', 'creator', 'reviewer', 'itemRequests'])
            ->withCount('itemRequests')
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->latest()
            ->paginate(20);

        $counts = [
            'total'    => Activity::count(),
            'pending'  => Activity::where('status', 'pending')->count(),
            'approved' => Activity::where('status', 'approved')->count(),
            'rejected' => Activity::where('status', 'rejected')->count(),
        ];

        return view('admin.activity-designs', compact('activities') + $counts);
    }

    public function approve(Activity $activity)
    {
        if (!$activity->isPending()) {
            return back()->with('error', 'This activity design has already been reviewed.');
        }

        $activity->update([
            'status'      => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        Notification::notifyUser(
            userId:  $activity->created_by,
            type:    'pr_approved',
            title:   'Activity Design Approved',
            message: 'Your activity design "' . $activity->name . '" has been approved by the Supply Office.',
            link:    '/ccis/requests'
        );

        return back()->with('success', 'Activity design "' . $activity->name . '" approved.');
    }

    public function reject(Request $request, Activity $activity)
    {
        // Remarks are REQUIRED when rejecting — the department deserves to know why.
        $request->validate(
            ['remarks' => 'required|string|min:5|max:1000'],
            ['remarks.required' => 'Please state the reason for rejecting this activity design.',
             'remarks.min'      => 'Please provide a meaningful reason (at least 5 characters).']
        );

        if (!$activity->isPending()) {
            return back()->with('error', 'This activity design has already been reviewed.');
        }

        $activity->update([
            'status'         => 'rejected',
            'review_remarks' => $request->remarks,
            'reviewed_by'    => Auth::id(),
            'reviewed_at'    => now(),
        ]);

        Notification::notifyUser(
            userId:  $activity->created_by,
            type:    'pr_rejected',
            title:   'Activity Design Rejected',
            message: 'Your activity design "' . $activity->name . '" was rejected. Reason: ' . $request->remarks,
            link:    '/ccis/requests'
        );

        return back()->with('success', 'Activity design "' . $activity->name . '" rejected with remarks.');
    }

    // ── Save PPMP procurement details + per-item unit costs ──
    // Mirrors the University's PPMP Excel: Object of Expenditure, Recommended
    // Mode of Procurement, Pre-Procurement Conference, Start/End of
    // Procurement Activity, Expected Delivery, Source of Funds, Budget Code
    // — plus a Unit Cost per line item, from which the Total Budget is
    // computed the same way the Excel does (Unit Cost × Qty, summed).
    // Available regardless of review status, since costing is typically
    // finalized by the Supply/Budget Office and may be revisited.
    public function savePpmp(Request $request, Activity $activity)
    {
        $data = $request->validate([
            'object_of_expenditure'      => 'nullable|string|max:255',
            'mode_of_procurement'        => 'nullable|string|max:255',
            'pre_procurement_conference' => 'nullable|string|max:50',
            'procurement_start'          => 'nullable|date',
            'procurement_end'            => 'nullable|date',
            'expected_delivery'          => 'nullable|date',
            'source_of_funds'            => 'nullable|string|max:100',
            'budget_code'                => 'nullable|string|max:50',
            'item_costs'                 => 'nullable|array',
            'item_costs.*'               => 'nullable|numeric|min:0',
        ]);

        $activity->update(collect($data)->except('item_costs')->toArray());

        foreach ($data['item_costs'] ?? [] as $itemRequestId => $unitCost) {
            ItemRequest::where('id', $itemRequestId)
                ->where('activity_id', $activity->id)
                ->update(['unit_cost' => $unitCost]);
        }

        return back()->with('success', 'PPMP details saved for "' . $activity->name . '".');
    }

    // ── PPMP-style print view, laid out like the University's PPMP Excel ──
    public function printView(Activity $activity)
    {
        $activity->load(['department', 'creator', 'reviewer', 'itemRequests']);

        return view('admin.prints.print-ppmp', compact('activity'));
    }
}