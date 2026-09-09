<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Per the client: Procurement belongs to CCIS end-to-end, same as PPMP.
// CCIS creates the Purchase Request (Ccis\ProcurementController::storePr);
// Admin/Supply Office only views, approves, or rejects it here.
class PrController extends Controller
{
    public function index(Request $request)
    {
        // Print-all: standalone print, no layout needed
        if ($request->print === 'all') {
            $prs = PurchaseRequest::with(['creator'])->latest()->get();
            return view('admin.pr-print-all', compact('prs'));
        }

        $prs      = PurchaseRequest::with(['creator', 'approver'])->latest()->paginate(15);
        $totalPr  = PurchaseRequest::count();
        $pending  = PurchaseRequest::where('status', 'pending')->count();
        $approved = PurchaseRequest::where('status', 'approved')->count();
        $rejected = PurchaseRequest::where('status', 'rejected')->count();

        $quarterSummary = [];
        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q) {
            $quarterSummary[$q] = [
                'count' => PurchaseRequest::where('quarter', $q)->count(),
                'cost'  => PurchaseRequest::where('quarter', $q)->sum('estimated_cost'),
            ];
        }

        return view('admin.pr', compact(
            'prs', 'totalPr', 'pending', 'approved', 'rejected',
            'quarterSummary'
        ));
    }

    // ── Approve — Admin sets the actual estimated cost, since CCIS
    // doesn't have visibility into supplier pricing. ──
    public function approve(Request $request, PurchaseRequest $pr)
    {
        if (!$pr->isPending()) {
            return back()->with('error', 'This purchase request has already been reviewed.');
        }

        $data = $request->validate([
            'unit_cost' => 'required|numeric|min:0',
        ]);

        $pr->update([
            'estimated_cost' => $data['unit_cost'] * $pr->quantity,
            'status'         => 'approved',
            'approved_by'    => Auth::id(),
            'approved_at'    => now(),
        ]);

        Notification::notifyUser(
            userId:  $pr->created_by,
            type:    'pr_approved',
            title:   'Purchase Request Approved',
            message: 'Your purchase request for "' . $pr->item_description . '" has been approved.',
            link:    '/ccis/procurement'
        );

        return back()->with('success', 'PR-' . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . ' approved.');
    }

    public function reject(Request $request, PurchaseRequest $pr)
    {
        $request->validate(
            ['review_remarks' => 'required|string|min:5|max:1000'],
            ['review_remarks.required' => 'Please state the reason for rejecting this purchase request.']
        );

        if (!$pr->isPending()) {
            return back()->with('error', 'This purchase request has already been reviewed.');
        }

        $pr->update([
            'status'         => 'rejected',
            'review_remarks' => $request->review_remarks,
            'approved_by'    => Auth::id(),
            'approved_at'    => now(),
        ]);

        Notification::notifyUser(
            userId:  $pr->created_by,
            type:    'pr_rejected',
            title:   'Purchase Request Rejected',
            message: 'Your purchase request for "' . $pr->item_description . '" was rejected. Reason: ' . $request->review_remarks,
            link:    '/ccis/procurement'
        );

        return back()->with('success', 'PR-' . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . ' rejected.');
    }

    // ── Live data for stat cards ──────────────────────
    public function liveData()
    {
        return response()->json([
            'total'    => PurchaseRequest::count(),
            'pending'  => PurchaseRequest::where('status', 'pending')->count(),
            'approved' => PurchaseRequest::where('status', 'approved')->count(),
            'rejected' => PurchaseRequest::where('status', 'rejected')->count(),
        ]);
    }

    // ── Print single PR ───────────────────────────────
    public function printView(PurchaseRequest $pr)
    {
        return view('admin.prints.print-pr', compact('pr'));
    }

    // ── Delete PR ─────────────────────────────────────
    public function destroy(PurchaseRequest $pr)
    {
        $pr->delete();
        return back()->with('success', 'PR-' . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . ' deleted.');
    }
}