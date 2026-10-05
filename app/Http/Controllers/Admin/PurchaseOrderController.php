<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// CCIS creates the Purchase Order (Ccis\ProcurementController::storePo);
// the Supply Office reviews it (approve/reject), then owns
// Process → Deliver → Cancel, since only it knows when the supplier
// actually ships/arrives. Marking a PO delivered creates its IAR, which
// CCIS inspects (Ccis\ProcurementController::acceptIar/rejectIar).
// The page itself is Admin\ProcurementController's Purchase Order tab.
class PurchaseOrderController extends Controller
{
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

        if (!$this->transition($po, ['pending'], [
            'unit_cost'   => $data['unit_cost'],
            'total_cost'  => $data['unit_cost'] * $po->quantity,
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ])) {
            return back()->with('error', 'This purchase order has already been reviewed.');
        }

        $this->notifyCreator($po, 'pr_approved', 'Purchase Order Approved',
            $po->po_no . ' ("' . $po->item_description . '") was approved by the Supply Office.');

        return back()->with('success', $po->po_no . ' approved. Print it and process when ready.');
    }

    public function reject(Request $request, PurchaseOrder $po)
    {
        $data = $request->validate(
            ['review_remarks' => 'required|string|min:5|max:1000'],
            ['review_remarks.required' => 'Please state the reason for rejecting this purchase order.']
        );

        if (!$this->transition($po, ['pending'], [
            'status'         => 'rejected',
            'review_remarks' => $data['review_remarks'],
            'approved_by'    => Auth::id(),
            'approved_at'    => now(),
        ])) {
            return back()->with('error', 'This purchase order has already been reviewed.');
        }

        $this->releaseSourcePr($po);

        $this->notifyCreator($po, 'pr_rejected', 'Purchase Order Rejected',
            $po->po_no . ' ("' . $po->item_description . '") was rejected. Reason: ' . $data['review_remarks']);

        return back()->with('success', $po->po_no . ' rejected.');
    }

    // ── Correct the cost after approval — the Supply Office owns pricing
    // and may need to adjust it (e.g. the supplier's price changed). Locked
    // once the PO is delivered, since the IAR/RIS are based on it. ──
    public function updateCost(Request $request, PurchaseOrder $po)
    {
        $data = $request->validate([
            'unit_cost' => 'required|numeric|min:0',
        ]);

        $oldTotal = (float) $po->total_cost;

        if (!$this->transition($po, ['approved', 'processing'], [
            'unit_cost'  => $data['unit_cost'],
            'total_cost' => $data['unit_cost'] * $po->quantity,
        ])) {
            return back()->with('error', 'The cost can only be changed while the PO is approved or processing.');
        }

        if (abs($oldTotal - (float) $po->total_cost) > 0.001) {
            $this->notifyCreator($po, 'pr_submitted', 'Purchase Order Cost Updated',
                $po->po_no . ' ("' . $po->item_description . '") cost changed from ₱'
                . number_format($oldTotal, 2) . ' to ₱' . number_format($po->total_cost, 2) . '.');
        }

        return back()->with('success', $po->po_no . ' cost updated to ₱' . number_format($po->total_cost, 2) . '.');
    }

    // ── Mark as Processing ────────────────────────────
    public function process(PurchaseOrder $po)
    {
        if (!$this->transition($po, ['approved'], ['status' => 'processing', 'processing_at' => now()])) {
            return back()->with('error', 'Only approved POs can be marked as processing.');
        }

        $this->notifyCreator($po, 'po_processing', 'Purchase Order Processing',
            $po->po_no . ' ("' . $po->item_description . '") is now being processed with the supplier.');

        return back()->with('success', $po->po_no . ' is now processing.');
    }

    // ── Mark as Delivered ─────────────────────────────
    public function deliver(Request $request, PurchaseOrder $po)
    {
        $data = $request->validate([
            'signatory' => 'required|string|max:255',
        ]);

        // Delivering to CCIS opens the IAR — CCIS inspects what it received.
        $iar = DB::transaction(function () use ($po, $data) {
            if (!$this->transition($po, ['processing'], [
                'status'        => 'delivered',
                'signatory'     => $data['signatory'],
                'delivered_at'  => now(),
                'iar_generated' => true,
            ])) {
                return null;
            }

            return $po->iar()->firstOrCreate([], [
                'item_description'   => $po->item_description,
                'quantity_delivered' => $po->quantity,
                'status'             => 'for_inspection',
                'created_by'         => $po->created_by,
            ]);
        });

        if (!$iar) {
            return back()->with('error', 'Only processing POs can be marked as delivered.');
        }

        $this->notifyCreator($po, 'po_delivered', 'Delivered — Please Inspect',
            $po->po_no . ' ("' . $po->item_description . '") was delivered to you. '
            . 'Inspect the items and accept or reject them on ' . $iar->iar_no . '.',
            '/ccis/procurement/inspections');

        return back()->with('success', $po->po_no . ' delivered — ' . $iar->iar_no . ' is waiting for CCIS inspection.');
    }

    // ── Cancel ────────────────────────────────────────
    public function cancel(PurchaseOrder $po)
    {
        if (!$this->transition($po, ['pending', 'approved', 'processing'], ['status' => 'cancelled'])) {
            return back()->with('error', 'This PO cannot be cancelled.');
        }

        $this->releaseSourcePr($po);

        $this->notifyCreator($po, 'pr_rejected', 'Purchase Order Cancelled',
            $po->po_no . ' ("' . $po->item_description . '") was cancelled by the Supply Office.');

        return back()->with('success', $po->po_no . ' cancelled.');
    }

    // ── Print view ────────────────────────────────────
    public function printView(PurchaseOrder $po)
    {
        $po->load(['creator', 'approver']);
        return view('admin.prints.print-po', ['printPo' => $po]);
    }

    // Keeps CCIS informed at every stage — they monitor the PO from
    // their Procurement page while Admin moves it along.
    private function notifyCreator(PurchaseOrder $po, string $type, string $title, string $message, string $link = '/ccis/procurement/purchase-orders'): void
    {
        if (!$po->created_by) {
            return;
        }

        Notification::notifyUser(
            userId:  $po->created_by,
            type:    $type,
            title:   $title,
            message: $message,
            link:    $link
        );
    }

    // A rejected/cancelled PO frees up its source Purchase Request so CCIS
    // can raise a new PO from it.
    private function releaseSourcePr(PurchaseOrder $po): void
    {
        if ($po->item_request_id) {
            ItemRequest::where('id', $po->item_request_id)->update(['po_generated' => false]);
        }
    }
}
