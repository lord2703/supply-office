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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Supply Office inventory.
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

    // Shows the inventory page.
    public function index()
    {
        $items      = InventoryItem::latest()->paginate(Setting::perPage());
        $totalValue = InventoryItem::selectRaw('COALESCE(SUM(unit_price * quantity), 0) AS v')->value('v');
        $lastPurchase = $this->lastPurchasePrices();

        // After a rejected edit the form opens again in edit mode, with what was typed
        $editing = old('_method') === 'PUT' && old('editing_id') ? InventoryItem::find(old('editing_id')) : null;
        $showAdjust = $editing && (int) old('quantity') !== (int) $editing->quantity;

        return view('admin.inventory', compact('items', 'totalValue', 'lastPurchase', 'editing', 'showAdjust'));
    }

    // Gets the latest purchase price of each item.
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

    // Adds an inventory item and records its starting quantity as the beginning balance.
    public function store(Request $request)
    {
        $data = $request->validate(self::RULES);
        $data['unit_price'] = $data['unit_price'] ?? 0;
        $data['created_by'] = Auth::id();

        DB::transaction(function () use ($data) {
            $item = InventoryItem::create($data);
            if ($item->quantity > 0) {
                Transaction::record($item, 'stock_in', $item->quantity, 'initial', ['remarks' => 'Beginning balance']);
            }
        });

        return back()->with('success', 'Item added successfully.');
    }

    // Updates an inventory item; a changed quantity needs a reason and is recorded as an adjustment.
    public function update(Request $request, InventoryItem $item)
    {
        $data = $request->validate(self::RULES + [
            'adjustment_reason' => [Rule::requiredIf((int) $request->input('quantity') !== (int) $item->quantity),
                                    'nullable', Rule::in(Transaction::ADJUSTMENT_REASONS)],
            'adjustment_note'   => ['nullable', 'string', 'max:255',
                                    Rule::requiredIf($request->input('adjustment_reason') === 'Other')],
        ], [
            'adjustment_reason.required' => 'Choose a reason for changing the quantity.',
            'adjustment_note.required'   => 'Describe the reason for the change.',
        ]);
        $reason = $data['adjustment_reason'] ?? null;
        $note   = $data['adjustment_note'] ?? null;
        unset($data['adjustment_reason'], $data['adjustment_note']);
        $data['unit_price'] = $data['unit_price'] ?? 0;

        $changes = DB::transaction(function () use ($item, $data, $reason, $note) {
            $item = InventoryItem::lockForUpdate()->find($item->id);
            $changes = $this->describeChanges($item, $data, $reason);
            $difference = (int) $data['quantity'] - (int) $item->quantity;

            $item->update($data);
            if ($difference !== 0) {
                Transaction::record($item, $difference > 0 ? 'stock_in' : 'stock_out', abs($difference), 'adjustment', [
                    'remarks' => $reason . ($note ? ': ' . $note : ''),
                ]);
            }

            return $changes;
        });

        return back()->with('success', $changes
            ? '"' . $data['name'] . '" updated: ' . implode('; ', $changes) . '.'
            : 'Item updated successfully (no changes).');
    }

    // Lists what an update changes on an item, e.g. "quantity: 20 → 15 (Damaged)".
    private function describeChanges(InventoryItem $item, array $data, ?string $reason): array
    {
        $changes = [];
        foreach (['name', 'category', 'unit', 'quantity', 'reorder_level'] as $field) {
            if ((string) $item->{$field} !== (string) $data[$field]) {
                $label = str_replace('_', ' ', $field);
                $changes[] = "$label: {$item->{$field}} → {$data[$field]}" . ($field === 'quantity' && $reason ? " ($reason)" : '');
            }
        }
        if ((float) $item->unit_price !== (float) $data['unit_price']) {
            $changes[] = 'unit price: ₱' . number_format((float) $item->unit_price, 2) . ' → ₱' . number_format((float) $data['unit_price'], 2);
        }
        if ((string) $item->description !== (string) ($data['description'] ?? '')) {
            $changes[] = 'description changed';
        }

        return $changes;
    }

    // Shows the printable stock card of an item: every movement with the running balance.
    public function stockCard(InventoryItem $item)
    {
        $movements = $item->transactions()->with('processor')->orderBy('created_at')->orderBy('id')->get();

        // Works back from today's quantity so the last balance always matches the inventory
        $balance = $item->quantity;
        foreach ($movements->reverse() as $movement) {
            $movement->balance = $balance;
            $balance -= $movement->isStockIn() ? $movement->quantity : -$movement->quantity;
        }
        $opening = $balance;

        return view('admin.prints.stock-card', compact('item', 'movements', 'opening'));
    }

    // Deletes an inventory item.
    public function destroy(InventoryItem $item)
    {
        $inUse = Transaction::where('inventory_item_id', $item->id)->where('source', '!=', 'initial')->exists()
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

    // Returns the stock counts for live updates.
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
