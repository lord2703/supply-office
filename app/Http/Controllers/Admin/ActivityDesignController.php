<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Notification;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Supply Office review of Activity Design proposals from departments.

class ActivityDesignController extends Controller
{
    // The list lives in the Procurement page's "Activity Design" tab
    // (ProcurementController); this URL is kept so notification links land there.
    public function index()
    {
        return redirect()->route('admin.procurement.index', 'activity-designs');
    }

    // Data for the Procurement page's Activity Design tab.
    public static function listingData(): array
    {
        // Pending first, then approved, then rejected (portable CASE rather
        // than MySQL-only FIELD()).
        $activities = Activity::with(['department', 'creator', 'reviewer', 'itemRequests'])
            ->withCount('itemRequests')
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(Setting::perPage());

        return [
            'activities' => $activities,
            'adTotal'    => Activity::count(),
            'adPending'  => Activity::where('status', 'pending')->count(),
            'adApproved' => Activity::where('status', 'approved')->count(),
            'adRejected' => Activity::where('status', 'rejected')->count(),
        ];
    }

    public function approve(Activity $activity)
    {
        if (!$this->transition($activity, ['pending'], [
            'status'      => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ])) {
            return back()->with('error', 'This activity design has already been reviewed.');
        }

        Notification::notifyUser(
            userId:  $activity->created_by,
            type:    'pr_approved',
            title:   'Activity Design Approved',
            message: 'Your activity design "' . $activity->name . '" has been approved by the Supply Office.',
            link:    '/ccis/procurement/purchase-requests'
        );

        return back()->with('success', 'Activity design "' . $activity->name . '" approved.');
    }

    public function reject(Request $request, Activity $activity)
    {
        // Remarks are REQUIRED when rejecting — the department deserves to know why.
        $data = $request->validate(
            ['remarks' => 'required|string|min:5|max:1000'],
            ['remarks.required' => 'Please state the reason for rejecting this activity design.',
             'remarks.min'      => 'Please provide a meaningful reason (at least 5 characters).']
        );

        if (!$this->transition($activity, ['pending'], [
            'status'         => 'rejected',
            'review_remarks' => $data['remarks'],
            'reviewed_by'    => Auth::id(),
            'reviewed_at'    => now(),
        ])) {
            return back()->with('error', 'This activity design has already been reviewed.');
        }

        Notification::notifyUser(
            userId:  $activity->created_by,
            type:    'pr_rejected',
            title:   'Activity Design Rejected',
            message: 'Your activity design "' . $activity->name . '" was rejected. Reason: ' . $data['remarks'],
            link:    '/ccis/procurement/purchase-requests'
        );

        return back()->with('success', 'Activity design "' . $activity->name . '" rejected with remarks.');
    }

    // ── "Print" now just opens the department's own uploaded PDF —
    // there's no structured data to lay out anymore, the PDF IS the
    // document.
    public function printView(Activity $activity)
    {
        if (!$activity->attachment_path) {
            return back()->with('error', 'No attachment has been uploaded for this activity design.');
        }

        return redirect(asset('storage/' . $activity->attachment_path));
    }
}