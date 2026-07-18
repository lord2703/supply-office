<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Notification;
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
        $suppliers  = Supplier::where('status', 'active')->orderBy('name')->get();

        $totalPo    = PurchaseOrder::count();
        $pending    = PurchaseOrder::where('status', 'pending')->count();
        $processing = PurchaseOrder::where('status', 'processing')->count();
        $delivered  = PurchaseOrder::where('status', 'delivered')->count();
        $cancelled  = PurchaseOrder::where('status', 'cancelled')->count();

        return view('admin.purchase-order', compact(
            'pos', 'suppliers', 'printPo',
            'totalPo', 'pending', 'processing', 'delivered', 'cancelled'
        ));
    }

    // ── Create PO — no approval needed ───────────────
    // Admin creates the PO, assigns supplier, prints it, then processes directly.
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_description' => 'required|string|max:255',
            'category'         => 'required|string',
            'unit'             => 'required|string',
            'quantity'         => 'required|integer|min:1',
            'unit_cost'        => 'required|numeric|min:0',
            'supplier_id'      => 'nullable|exists:suppliers,id',
            'delivery_terms'   => 'nullable|string|max:255',
            'remarks'          => 'nullable|string',
        ]);

        $data['total_cost'] = $data['unit_cost'] * $data['quantity'];
        $data['status']     = 'pending';
        $data['created_by'] = Auth::id();

        PurchaseOrder::create($data);

        return back()->with('success', 'Purchase Order created. Print it and process when ready.');
    }

    // ── Mark as Processing ────────────────────────────
    public function process(PurchaseOrder $po)
    {
        if (!in_array($po->status, ['pending', 'approved'])) {
            return back()->with('error', 'Only pending POs can be marked as processing.');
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

        return back()->with('success', 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' marked as delivered.');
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

    // ── Generate IAR ──────────────────────────────────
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

    // ── Print view ────────────────────────────────────
    public function printView(Request $request, PurchaseOrder $po)
    {
        $po->load(['supplier', 'creator', 'approver']);
        return view('admin.prints.print-po', ['printPo' => $po]);
    }
}