<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    public function index()
    {
        $items = InventoryItem::latest()->paginate(15);
        return view('admin.inventory', compact('items'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'category'      => 'required|string',
            'unit'          => 'required|string',
            'quantity'      => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
            'description'   => 'nullable|string',
        ]);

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
            'description'   => 'nullable|string',
        ]);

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