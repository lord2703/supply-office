<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

        $this->notifyCreator($po, 'pr_approved', 'Purchase Order Approved',
            $this->poNo($po) . ' ("' . $po->item_description . '") was approved by the Supply Office.');

        return back()->with('success', $this->poNo($po) . ' approved. Print it and process when ready.');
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

        $this->releaseSourcePr($po);

        $this->notifyCreator($po, 'pr_rejected', 'Purchase Order Rejected',
            $this->poNo($po) . ' ("' . $po->item_description . '") was rejected. Reason: ' . $request->review_remarks);

        return back()->with('success', $this->poNo($po) . ' rejected.');
    }

    // ── Correct the cost after approval — the Supply Office owns pricing
    // and may need to adjust it (e.g. the supplier's price changed). Locked
    // once the PO is delivered, since the IAR/RIS are based on it. ──
    public function updateCost(Request $request, PurchaseOrder $po)
    {
        if (!in_array($po->status, ['approved', 'processing'], true)) {
            return back()->with('error', 'The cost can only be changed while the PO is approved or processing.');
        }

        $data = $request->validate([
            'unit_cost' => 'required|numeric|min:0',
        ]);

        $oldTotal = (float) $po->total_cost;
        $po->update([
            'unit_cost'  => $data['unit_cost'],
            'total_cost' => $data['unit_cost'] * $po->quantity,
        ]);

        if (abs($oldTotal - (float) $po->total_cost) > 0.001) {
            $this->notifyCreator($po, 'pr_submitted', 'Purchase Order Cost Updated',
                $this->poNo($po) . ' ("' . $po->item_description . '") cost changed from ₱'
                . number_format($oldTotal, 2) . ' to ₱' . number_format($po->total_cost, 2) . '.');
        }

        return back()->with('success', $this->poNo($po) . ' cost updated to ₱' . number_format($po->total_cost, 2) . '.');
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

        $this->notifyCreator($po, 'po_processing', 'Purchase Order Processing',
            $this->poNo($po) . ' ("' . $po->item_description . '") is now being processed with the supplier.');

        return back()->with('success', $this->poNo($po) . ' is now processing.');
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

        // Delivering to CCIS opens the IAR — CCIS inspects what it received.
        $iar = DB::transaction(function () use ($po, $request) {
            $po->update([
                'status'        => 'delivered',
                'signatory'     => $request->signatory,
                'delivered_at'  => now(),
                'iar_generated' => true,
            ]);

            return $po->iar()->firstOrCreate([], [
                'item_description'   => $po->item_description,
                'quantity_delivered' => $po->quantity,
                'status'             => 'for_inspection',
                'created_by'         => $po->created_by,
            ]);
        });

        $this->notifyCreator($po, 'po_delivered', 'Delivered — Please Inspect',
            $this->poNo($po) . ' ("' . $po->item_description . '") was delivered to you. '
            . 'Inspect the items and accept or reject them on ' . $iar->iar_no . '.',
            '/ccis/procurement/inspections');

        return back()->with('success', $this->poNo($po) . ' delivered — ' . $iar->iar_no . ' is waiting for CCIS inspection.');
    }

    // ── Cancel ────────────────────────────────────────
    public function cancel(PurchaseOrder $po)
    {
        if (!in_array($po->status, ['pending', 'approved', 'processing'])) {
            return back()->with('error', 'This PO cannot be cancelled.');
        }

        $po->update(['status' => 'cancelled']);

        $this->releaseSourcePr($po);

        $this->notifyCreator($po, 'pr_rejected', 'Purchase Order Cancelled',
            $this->poNo($po) . ' ("' . $po->item_description . '") was cancelled by the Supply Office.');

        return back()->with('success', $this->poNo($po) . ' cancelled.');
    }

    private function poNo(PurchaseOrder $po): string
    {
        return 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT);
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
        if ($po->purchase_request_id) {
            // Legacy link from before PRs were merged into item requests.
            PurchaseRequest::where('id', $po->purchase_request_id)->update(['po_generated' => false]);
        }
    }

    // ── Print view ────────────────────────────────────
    public function printView(Request $request, PurchaseOrder $po)
    {
        $po->load(['creator', 'approver']);
        return view('admin.prints.print-po', ['printPo' => $po]);
    }
}