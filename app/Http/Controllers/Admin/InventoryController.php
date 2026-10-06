<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DepartmentInventory;
use App\Models\Iar;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Ris;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    private const RULES = [
        'name'          => 'required|string|max:255',
        'category'      => 'required|string|max:100',
        'unit'          => 'required|string|max:50',
        'quantity'      => 'required|integer|min:0',
        'reorder_level' => 'required|integer|min:0',
        'unit_price'    => 'nullable|numeric|min:0',
        'description'   => 'nullable|string|max:1000',
    ];

    public function index()
    {
        $items      = InventoryItem::latest()->paginate(Setting::perPage());
        $totalValue = InventoryItem::selectRaw('COALESCE(SUM(unit_price * quantity), 0) AS v')->value('v');
        $lastPurchase = $this->lastPurchasePrices();

        return view('admin.inventory', compact('items', 'totalValue', 'lastPurchase'));
    }

    /**
     * Latest unit cost each item was bought at, from accepted IARs of
     * approved POs. Shown beside the standard price; never applied automatically.
     *
     * @return array<int, array{cost: float, date: \Illuminate\Support\Carbon, po: string}>
     */
    private function lastPurchasePrices(): array
    {
        $byName = InventoryItem::pluck('id', 'name');
        $prices = [];

        Iar::whereIn('status', ['accepted', 'partial'])
            ->with('purchaseOrder.itemRequest')
            ->latest('inspected_at')->limit(500)->get()
            ->each(function (Iar $iar) use ($byName, &$prices) {
                $po = $iar->purchaseOrder;
                if (!$po || $po->unit_cost <= 0) return;
                $itemId = $po->itemRequest?->inventory_item_id ?? $byName[$iar->item_description] ?? null;
                if ($itemId && !isset($prices[$itemId])) {
                    $prices[$itemId] = [
                        'cost' => (float) $po->unit_cost,
                        'date' => $iar->inspected_at ?? $iar->updated_at,
                        'po'   => $po->po_no,
                    ];
                }
            });

        return $prices;
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::RULES);
        $data['unit_price'] = $data['unit_price'] ?? 0;
        $data['created_by'] = Auth::id();

        InventoryItem::create($data);

        return back()->with('success', 'Item added successfully.');
    }

    public function update(Request $request, InventoryItem $item)
    {
        $data = $request->validate(self::RULES);
        $data['unit_price'] = $data['unit_price'] ?? 0;

        $item->update($data);
        return back()->with('success', 'Item updated successfully.');
    }

    public function destroy(InventoryItem $item)
    {
        // Items with transactions, requisitions, requests or department stock
        // can't be deleted, because the database would delete those records too.
        $inUse = Transaction::where('inventory_item_id', $item->id)->exists()
            || Ris::where('inventory_item_id', $item->id)->exists()
            || ItemRequest::where('inventory_item_id', $item->id)->exists()
            || DepartmentInventory::where('inventory_item_id', $item->id)->where('quantity', '>', 0)->exists();

        if ($inUse) {
            return back()->with('error', '"' . $item->name . '" has transaction, requisition or request history, so it can\'t be deleted. '
                . 'Set its quantity to 0 instead if it is no longer stocked.');
        }

        $item->delete();
        return back()->with('success', 'Item deleted successfully.');
    }

    public function liveData()
    {
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();

        return response()->json([
            'total'    => $items->count(),
            'in_stock' => $items->where('quantity', '>', 0)->count(),
            'low'      => $items->where('status_class', 'low')->count(),
            'out'      => $items->where('status_class', 'out')->count(),
            'items'    => $items->map(fn($i) => [
                'id'       => $i->id,
                'quantity' => $i->quantity,
                'status'   => $i->status_class,
            ]),
        ]);
    }
}
