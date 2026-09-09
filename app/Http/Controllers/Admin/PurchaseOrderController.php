<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Per the client: Procurement belongs to CCIS end-to-end, same as PPMP.
// CCIS creates the Purchase Order (Ccis\ProcurementController::storePo);
// Admin/Supply Office reviews it (approve/reject), then still owns
// Process → Deliver → Cancel, since only Admin knows when the supplier
// actually ships/arrives. IAR generation also moved to CCIS — see
// Ccis\ProcurementController::generateIar.
class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $printPo = null;
        if ($request->print && $request->id) {
            $printPo = PurchaseOrder::with(['creator', 'approver'])->find($request->id);
        }

        $pos = PurchaseOrder::with(['creator', 'approver'])->latest()->paginate(15);

        $totalPo    = PurchaseOrder::count();
        $pending    = PurchaseOrder::where('status', 'pending')->count();
        $processing = PurchaseOrder::where('status', 'processing')->count();
        $delivered  = PurchaseOrder::where('status', 'delivered')->count();
        $cancelled  = PurchaseOrder::whereIn('status', ['cancelled', 'rejected'])->count();

        return view('admin.purchase-order', compact(
            'pos', 'printPo',
            'totalPo', 'pending', 'processing', 'delivered', 'cancelled'
        ));
    }

    // ── Approve — Admin sets the actual unit cost once a supplier/price
    // is settled, since CCIS doesn't have visibility into that. ──
    public function approve(Request $request, PurchaseOrder $po)
    {
        if (!$po->isPending()) {
            return back()->with('error', 'This purchase order has already been reviewed.');
        }

        $data = $request->validate([
            'unit_cost' => 'required|numeric|min:0',
        ]);

        $po->update([
            'unit_cost'   => $data['unit_cost'],
            'total_cost'  => $data['unit_cost'] * $po->quantity,
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' approved. Print it and process when ready.');
    }

    public function reject(Request $request, PurchaseOrder $po)
    {
        $request->validate(
            ['review_remarks' => 'required|string|min:5|max:1000'],
            ['review_remarks.required' => 'Please state the reason for rejecting this purchase order.']
        );

        if (!$po->isPending()) {
            return back()->with('error', 'This purchase order has already been reviewed.');
        }

        $po->update([
            'status'         => 'rejected',
            'review_remarks' => $request->review_remarks,
            'approved_by'    => Auth::id(),
            'approved_at'    => now(),
        ]);

        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' rejected.');
    }

    // ── Mark as Processing ────────────────────────────
    public function process(PurchaseOrder $po)
    {
        if ($po->status !== 'approved') {
            return back()->with('error', 'Only approved POs can be marked as processing.');
        }

        $po->update([
            'status'        => 'processing',
            'processing_at' => now(),
        ]);

        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' is now processing.');
    }

    // ── Mark as Delivered ─────────────────────────────
    public function deliver(Request $request, PurchaseOrder $po)
    {
        $request->validate([
            'signatory' => 'required|string|max:255',
        ]);

        if ($po->status !== 'processing') {
            return back()->with('error', 'Only processing POs can be marked as delivered.');
        }

        $po->update([
            'status'       => 'delivered',
            'signatory'    => $request->signatory,
            'delivered_at' => now(),
        ]);

        Notification::notifyUser(
            userId:  $po->created_by,
            type:    'pr_approved',
            title:   'Purchase Order Delivered',
            message: 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' ("' . $po->item_description . '") has arrived. Please confirm to generate the IAR.',
            link:    '/ccis/procurement'
        );

        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' marked as delivered — CCIS has been notified to confirm.');
    }

    // ── Cancel ────────────────────────────────────────
    public function cancel(PurchaseOrder $po)
    {
        if (!in_array($po->status, ['pending', 'approved', 'processing'])) {
            return back()->with('error', 'This PO cannot be cancelled.');
        }

        $po->update(['status' => 'cancelled']);
        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' cancelled.');
    }

    // ── Print view ────────────────────────────────────
    public function printView(Request $request, PurchaseOrder $po)
    {
        $po->load(['creator', 'approver']);
        return view('admin.prints.print-po', ['printPo' => $po]);
    }
}