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
        $uid        = Auth::id();
        $dateFrom   = $request->get('date_from');
        $dateTo     = $request->get('date_to');
        $status     = $request->get('status');
        $activityId = $request->get('activity_id');

        $query = ItemRequest::where('requester_id', $uid)->with(['inventoryItem', 'department', 'activity']);

        if ($dateFrom)   $query->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)     $query->whereDate('created_at', '<=', $dateTo);
        if ($status)     $query->where('status', $status);
        if ($activityId) $query->where('activity_id', $activityId);

        $requests = $query->latest()->get();

        $summary = [
            'total'       => $requests->count(),
            'approved'    => $requests->where('status', 'approved')->count(),
            'pending'     => $requests->whereIn('status', ['pending', 'partial_offered'])->count(),
            'disapproved' => $requests->whereIn('status', ['disapproved', 'cancelled'])->count(),
            'total_qty'   => $requests->where('status', 'approved')->sum('quantity_approved') ??
                             $requests->where('status', 'approved')->sum('quantity_requested'),
        ];

        // For the Activity filter dropdown — every Activity Design this department has created.
        $activities = Activity::where('department_id', $this->departmentId())->orderBy('name')->get();

        return view('ccis.reports', compact('requests', 'summary', 'dateFrom', 'dateTo', 'status', 'activityId', 'activities'));
    }
}