<?php

namespace App\Http\Controllers\Ppmp;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $printPo = null;
        if ($request->print && $request->id) {
            $printPo = PurchaseOrder::with(['supplier', 'creator', 'approver'])->find($request->id);
        }

        $pos        = PurchaseOrder::with(['supplier', 'creator'])->latest()->paginate(15);

        // Suppliers only needed by Admin (to assign when approving)
        $suppliers  = Auth::user()->isAdmin()
                        ? Supplier::where('status', 'active')->orderBy('name')->get()
                        : collect();

        $totalPo    = PurchaseOrder::count();
        $pending    = PurchaseOrder::where('status', 'pending')->count();
        $approved   = PurchaseOrder::where('status', 'approved')->count();
        $processing = PurchaseOrder::where('status', 'processing')->count();
        $delivered  = PurchaseOrder::where('status', 'delivered')->count();
        $cancelled  = PurchaseOrder::where('status', 'cancelled')->count();

        return view('ppmp.purchase-order', compact(
            'pos', 'suppliers', 'printPo',
            'totalPo', 'pending', 'approved',
            'processing', 'delivered', 'cancelled'
        ));
    }

    // ── PPMP: Create PO (no supplier — Admin assigns later) ──
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_description' => 'required|string|max:255',
            'category'         => 'required|string',
            'unit'             => 'required|string',
            'quantity'         => 'required|integer|min:1',
            'unit_cost'        => 'required|numeric|min:0',
            'remarks'          => 'nullable|string',
        ]);

        $data['total_cost'] = $data['unit_cost'] * $data['quantity'];
        $data['status']     = 'pending';
        $data['created_by'] = Auth::id();

        PurchaseOrder::create($data);

        \App\Models\Notification::notifyAdmins(
            type:    'po_processing',
            title:   'New Purchase Order Submitted',
            message: Auth::user()->name . ' submitted a PO for "' . $data['item_description'] . '".',
            link:    '/admin/po'
        );

        return back()->with('success', 'Purchase Order submitted. The Supply Office will review and assign a supplier.');
    }

    // ── Admin: Approve + assign supplier ─────────────
    public function approve(Request $request, PurchaseOrder $po)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'unit_cost'   => 'nullable|numeric|min:0',
        ]);

        $unitCost  = $request->unit_cost ?? ($po->total_cost / max($po->quantity, 1));
        $totalCost = $unitCost * $po->quantity;

        $po->update([
            'status'      => 'approved',
            'supplier_id' => $request->supplier_id,
            'unit_cost'   => $unitCost,
            'total_cost'  => $totalCost,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' approved and supplier assigned.');
    }

    // ── Admin: Mark as Processing ─────────────────────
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

    // ── Admin: Mark as Delivered (with signatory) ─────
    public function deliver(Request $request, PurchaseOrder $po)
    {
        $request->validate([
            'signatory' => 'required|string|max:255',
        ], [
            'signatory.required' => 'Signatory name is required.',
        ]);

        if ($po->status !== 'processing') {
            return back()->with('error', 'Only processing POs can be marked as delivered.');
        }

        $po->update([
            'status'       => 'delivered',
            'signatory'    => $request->signatory,
            'delivered_at' => now(),
        ]);

        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' marked as delivered.');
    }

    // ── Admin: Cancel ─────────────────────────────────
    public function cancel(PurchaseOrder $po)
    {
        if (!in_array($po->status, ['pending', 'approved'])) {
            return back()->with('error', 'Only pending or approved POs can be cancelled.');
        }

        $po->update(['status' => 'cancelled']);
        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' cancelled.');
    }

    // ── Admin: Generate IAR ───────────────────────────
    public function generateIar(PurchaseOrder $po)
    {
        if ($po->status !== 'delivered') {
            return back()->with('error', 'Only delivered POs can generate an IAR.');
        }
        if ($po->iar_generated) {
            return back()->with('error', 'IAR already generated for this PO.');
        }

        \App\Models\Iar::create([
            'purchase_order_id'  => $po->id,
            'supplier_id'        => $po->supplier_id,
            'item_description'   => $po->item_description,
            'quantity_delivered' => $po->quantity,
            'status'             => 'for_inspection',
            'created_by'         => Auth::id(),
        ]);

        $po->update(['iar_generated' => true]);
        return back()->with('success', 'IAR generated for PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . '.');
    }

    public function printView(PurchaseOrder $po)
    {
        return view('ppmp.po-print', compact('po'));
    }
}