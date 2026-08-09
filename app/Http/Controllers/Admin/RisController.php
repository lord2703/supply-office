<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ris;
use App\Models\InventoryItem;
use App\Models\Department;
use App\Models\DepartmentInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RisController extends Controller
{
    /**
     * The system now serves CCIS only, so every RIS is scoped to the single
     * CCIS department record instead of asking the user to pick one.
     */
    private function ccisDepartmentId(): int
    {
        return Department::firstOrCreate(
            ['name' => 'CCIS'],
            ['description' => 'College of Computing and Information Sciences']
        )->id;
    }

    public function index(Request $request)
    {
        $printRis = null;
        if ($request->print && $request->id) {
            $printRis = Ris::with(['inventoryItem','department','requestedBy','issuedBy'])->find($request->id);
        }

        $ris         = Ris::with(['inventoryItem', 'department', 'requestedBy'])->latest()->paginate(15);
        $totalRis    = Ris::count();
        $pending     = Ris::where('status', 'pending')->count();
        $issued      = Ris::where('status', 'issued')->count();
        $denied      = Ris::where('status', 'denied')->count();
        $items       = InventoryItem::where('quantity', '>', 0)->get();

        return view('admin.ris', compact(
            'ris', 'totalRis', 'pending', 'issued', 'denied',
            'items', 'printRis'
        ));
    }

    public function printView(Ris $ris)
    {
        $ris->load(['inventoryItem', 'department', 'requestedBy', 'issuedBy']);
        return view('admin.prints.print-ris', ['printRis' => $ris]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id'  => 'required|exists:inventory_items,id',
            'quantity_requested' => 'required|integer|min:1',
            'purpose'            => 'required|string',
            'remarks'            => 'nullable|string',
        ]);

        $data['department_id'] = $this->ccisDepartmentId();
        $data['requested_by']  = Auth::id();
        $data['status']        = 'pending';
        Ris::create($data);

        return back()->with('success', 'Requisition submitted successfully.');
    }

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
            DepartmentInventory::addStock($ris->department_id, $ris->inventory_item_id, $data['quantity_issued']);
        });

        return back()->with('success', 'Items issued and inventory updated.');
    }

    public function deny(Ris $ris)
    {
        $ris->update(['status' => 'denied']);
        return back()->with('success', 'Requisition denied.');
    }

}