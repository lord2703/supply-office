<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Per the client: Procurement belongs to CCIS end-to-end, same as PPMP.
// CCIS creates the Requisition/Issue Slip (Ccis\ProcurementController::storeRis);
// Admin/Supply Office only views, issues (approves), or denies (rejects) it here.
class RisController extends Controller
{
    public function index(Request $request)
    {
        $printRis = null;
        if ($request->print && $request->id) {
            $printRis = Ris::with(['inventoryItem','department','requestedBy','issuedBy'])->find($request->id);
        }

        $ris      = Ris::with(['inventoryItem', 'department', 'requestedBy'])->latest()->paginate(15);
        $totalRis = Ris::count();
        $pending  = Ris::where('status', 'pending')->count();
        $issued   = Ris::where('status', 'issued')->count();
        $denied   = Ris::where('status', 'denied')->count();

        return view('admin.ris', compact(
            'ris', 'totalRis', 'pending', 'issued', 'denied', 'printRis'
        ));
    }

    public function printView(Ris $ris)
    {
        $ris->load(['inventoryItem', 'department', 'requestedBy', 'issuedBy']);
        return view('admin.prints.print-ris', ['printRis' => $ris]);
    }

    // ── Issue — this IS the "approve" action for a RIS: Admin confirms
    // stock is available and releases it. ──
    public function issue(Request $request, Ris $ris)
    {
        $data = $request->validate([
            'quantity_issued' => 'required|integer|min:1|max:' . $ris->quantity_requested,
            'remarks'         => 'nullable|string',
        ]);

        $item = $ris->inventoryItem;
        if ($item->quantity < $data['quantity_issued']) {
            return back()->with('error', "Insufficient stock. Available: {$item->quantity} {$item->unit}.");
        }

        DB::transaction(function () use ($ris, $data, $item) {
            $ris->update([
                'quantity_issued' => $data['quantity_issued'],
                'remarks'         => $data['remarks'] ?? $ris->remarks,
                'status'          => 'issued',
                'issued_by'       => Auth::id(),
                'issued_at'       => now(),
            ]);
            $item->decrement('quantity', $data['quantity_issued']);

            // Credit the receiving department's own inventory — this is what
            // makes the item show up in that department's "My Inventory" view,
            // separate from the Supply Office's own central stock above.
            \App\Models\DepartmentInventory::addStock($ris->department_id, $ris->inventory_item_id, $data['quantity_issued']);
        });

        return back()->with('success', 'Items issued and inventory updated.');
    }

    // ── Deny — this IS the "reject" action for a RIS. ──
    public function deny(Ris $ris)
    {
        $ris->update(['status' => 'denied']);
        return back()->with('success', 'Requisition denied.');
    }

}