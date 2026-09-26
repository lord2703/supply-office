<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Iar;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    public function index()
    {
        $items      = InventoryItem::latest()->paginate(15);
        $totalValue = InventoryItem::selectRaw('COALESCE(SUM(unit_price * quantity), 0) AS v')->value('v');
        $lastPurchase = $this->lastPurchasePrices();

        return view('admin.inventory', compact('items', 'totalValue', 'lastPurchase'));
    }

    /**
     * Latest actual unit cost each item was bought at — from accepted
     * deliveries (IAR) of approved POs. Shown next to the standard price so
     * the Supply Office can decide whether to update it; never applied
     * automatically. Same item matching as IarController::accept.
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
                        'po'   => 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT),
                    ];
                }
            });

        return $prices;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'category'      => 'required|string',
            'unit'          => 'required|string',
            'quantity'      => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
            'unit_price'    => 'nullable|numeric|min:0',
            'description'   => 'nullable|string',
        ]);
        $data['unit_price'] = $data['unit_price'] ?? 0;

        $data['created_by'] = Auth::id();
        InventoryItem::create($data);

        return back()->with('success', 'Item added successfully.');
    }

    public function update(Request $request, InventoryItem $item)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'category'      => 'required|string',
            'unit'          => 'required|string',
            'quantity'      => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
            'unit_price'    => 'nullable|numeric|min:0',
            'description'   => 'nullable|string',
        ]);
        $data['unit_price'] = $data['unit_price'] ?? 0;

        $item->update($data);
        return back()->with('success', 'Item updated successfully.');
    }

    public function destroy(InventoryItem $item)
    {
        $item->delete();
        return back()->with('success', 'Item deleted successfully.');
    }

    public function increment(InventoryItem $item)
    {
        $item->increment('quantity');
        return back()->with('success', 'Stock increased.');
    }

    public function decrement(InventoryItem $item)
    {
        if ($item->quantity > 0) {
            $item->decrement('quantity');
            return back()->with('success', 'Stock decreased.');
        }
        return back()->with('error', 'Stock is already at 0.');
    }

    public function liveData()
    {
        $items = \App\Models\InventoryItem::orderBy('category')->orderBy('name')->get();
        return response()->json([
            'total'    => $items->count(),
            'in_stock' => $items->where('quantity', '>', 0)->count(),
            'low'      => $items->filter(fn($i) => $i->quantity > 0 && $i->quantity <= $i->reorder_level)->count(),
            'out'      => $items->where('quantity', 0)->count(),
            'items'    => $items->map(fn($i) => [
                'id'       => $i->id,
                'quantity' => $i->quantity,
                'status'   => $i->quantity == 0 ? 'out' : ($i->quantity <= $i->reorder_level ? 'low' : 'in'),
            ]),
        ]);
    }
}