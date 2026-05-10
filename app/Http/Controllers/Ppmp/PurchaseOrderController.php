<?php

namespace App\Http\Controllers\Ppmp;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Iar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $printPo = null;
        if ($request->print && $request->id) {
            $printPo = PurchaseOrder::with(['supplier','creator'])->find($request->id);
        }

        $pos       = PurchaseOrder::with(['supplier', 'purchaseRequest'])->latest()->paginate(15);
        $totalPo   = PurchaseOrder::count();
        $pending   = PurchaseOrder::where('status', 'pending')->count();
        $delivered = PurchaseOrder::where('status', 'delivered')->count();
        $cancelled = PurchaseOrder::where('status', 'cancelled')->count();

        return view('ppmp.purchase-order', compact('pos', 'totalPo', 'pending', 'delivered', 'cancelled', 'printPo'));
    }

    public function deliver(PurchaseOrder $po)
    {
        $po->update(['status' => 'delivered', 'delivered_at' => now()]);
        return back()->with('success', 'PO marked as delivered.');
    }

    public function generateIar(PurchaseOrder $po)
    {
        if ($po->status !== 'delivered') {
            return back()->with('error', 'Only delivered POs can generate an IAR.');
        }
        if ($po->iar_generated) {
            return back()->with('error', 'IAR already generated for this PO.');
        }

        Iar::create([
            'purchase_order_id'  => $po->id,
            'supplier_id'        => $po->supplier_id,
            'item_description'   => $po->item_description,
            'quantity_delivered' => $po->quantity,
            'status'             => 'for_inspection',
            'created_by'         => Auth::id(),
        ]);

        $po->update(['iar_generated' => true]);
        return back()->with('success', 'IAR generated successfully.');
    }

    public function cancel(PurchaseOrder $po)
    {
        $po->update(['status' => 'cancelled']);
        return back()->with('success', 'Purchase Order cancelled.');
    }

    public function printView(PurchaseOrder $po)
    {
        return view('ppmp.po-print', compact('po'));
    }
}