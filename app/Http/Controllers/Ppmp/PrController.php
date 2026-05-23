<?php

namespace App\Http\Controllers\Ppmp;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrController extends Controller
{
    public function index(Request $request)
    {
        // Print-all: standalone print, no layout needed
        if ($request->print === 'all') {
            $prs = PurchaseRequest::with(['creator', 'approver'])->latest()->get();
            return view('ppmp.pr-print-all', compact('prs'));
        }

        $prs      = PurchaseRequest::with(['creator', 'approver'])->latest()->paginate(15);
        $items    = \App\Models\InventoryItem::orderBy('name')->get();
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

        return view('ppmp.pr', compact(
            'prs', 'items', 'totalPr', 'pending', 'approved', 'rejected',
            'quarterSummary'
        ));
    }

    // ── PPMP: Submit new PR + notify admins ───────────
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_description' => 'required|string|max:255',
            'category'         => 'required|string',
            // classification removed
            'unit'             => 'required|string',
            'quantity'         => 'required|integer|min:1',
            'estimated_cost'   => 'required|numeric|min:0',
            'quarter'          => 'required|in:Q1,Q2,Q3,Q4',
            'fiscal_year'      => 'required|integer|min:2020',
            'remarks'          => 'nullable|string',
        ]);

        $data['created_by'] = Auth::id();
        $data['status']     = 'pending';

        $pr = PurchaseRequest::create($data);

        Notification::notifyAdmins(
            type:    'pr_submitted',
            title:   'New Purchase Request',
            message: Auth::user()->name . ' submitted a PR for "' . $pr->item_description . '" (' . $pr->quarter . ' ' . $pr->fiscal_year . ').',
            link:    '/admin/pr'
        );

        return back()->with('success', 'Purchase Request submitted. Waiting for admin approval.');
    }

    // ── Admin: Approve + notify PPMP user ─────────────
    public function approve(PurchaseRequest $pr)
    {
        $pr->update([
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        if ($pr->created_by) {
            Notification::notifyUser(
                userId:  $pr->created_by,
                type:    'pr_approved',
                title:   'Purchase Request Approved',
                message: 'Your PR for "' . $pr->item_description . '" has been approved. A Purchase Order will be generated.',
                link:    '/admin/pr'
            );
        }

        return back()->with('success', 'PR-' . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . ' approved.');
    }

    // ── Admin: Reject + notify PPMP user ──────────────
    public function reject(PurchaseRequest $pr)
    {
        $pr->update(['status' => 'rejected']);

        if ($pr->created_by) {
            Notification::notifyUser(
                userId:  $pr->created_by,
                type:    'pr_rejected',
                title:   'Purchase Request Rejected',
                message: 'Your PR for "' . $pr->item_description . '" has been rejected by the admin.',
                link:    '/admin/pr'
            );
        }

        return back()->with('success', 'PR-' . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . ' rejected.');
    }

    // ── Admin: Generate PO ────────────────────────────
    public function generatePo(PurchaseRequest $pr)
    {
        if ($pr->status !== 'approved') {
            return back()->with('error', 'Only approved PRs can generate a Purchase Order.');
        }
        if ($pr->po_generated) {
            return back()->with('error', 'PO already generated for this PR.');
        }

        PurchaseOrder::create([
            'purchase_request_id' => $pr->id,
            'item_description'    => $pr->item_description,
            'category'            => $pr->category,
            'unit'                => $pr->unit,
            'quantity'            => $pr->quantity,
            'unit_cost'           => $pr->estimated_cost / max($pr->quantity, 1),
            'total_cost'          => $pr->estimated_cost,
            'status'              => 'pending',
            'created_by'          => Auth::id(),
        ]);

        $pr->update(['po_generated' => true, 'status' => 'processing']);

        if ($pr->created_by) {
            Notification::notifyUser(
                userId:  $pr->created_by,
                type:    'po_processing',
                title:   'Purchase Order Created',
                message: 'A Purchase Order has been generated for your PR "' . $pr->item_description . '". It is now being processed.',
                link:    '/admin/po'
            );
        }

        return back()->with('success', 'Purchase Order generated successfully.');
    }

    // ── Admin: Delete ─────────────────────────────────
    public function destroy(PurchaseRequest $pr)
    {
        $pr->delete();
        return back()->with('success', 'PR deleted successfully.');
    }

    public function printView(PurchaseRequest $pr)
    {
        return view('ppmp.pr-print', compact('pr'));
    }

    public function liveData()
    {
        return response()->json([
            'total'    => \App\Models\PurchaseRequest::count(),
            'pending'  => \App\Models\PurchaseRequest::where('status', 'pending')->count(),
            'approved' => \App\Models\PurchaseRequest::where('status', 'approved')->count(),
            'rejected' => \App\Models\PurchaseRequest::where('status', 'rejected')->count(),
        ]);
    }
}