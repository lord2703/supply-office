<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Iar;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class IarController extends Controller
{
    public function index(Request $request)
    {
        $printIar = null;
        if ($request->print && $request->id) {
            $printIar = Iar::with(['purchaseOrder', 'inspector'])->find($request->id);
        }

        $iars          = Iar::with(['purchaseOrder', 'inspector'])->latest()->paginate(15);
        $totalIar      = Iar::count();
        $forInspection = Iar::where('status', 'for_inspection')->count();
        $accepted      = Iar::where('status', 'accepted')->count();
        $rejected      = Iar::where('status', 'rejected')->count();

        return view('admin.iar', compact('iars', 'totalIar', 'forInspection', 'accepted', 'rejected', 'printIar'));
    }

    public function printView(Iar $iar)
    {
        $iar->load(['purchaseOrder', 'inspector']);
        return view('admin.prints.print-iar', ['printIar' => $iar]);
    }

    public function accept(Request $request, Iar $iar)
    {
        $data = $request->validate([
            'quantity_accepted' => 'required|integer|min:1|max:' . $iar->quantity_delivered,
            'delivery_type'     => 'required|in:complete,partial',
            'remarks'           => 'nullable|string',
        ]);

        $status = $data['delivery_type'] === 'partial' ? 'partial' : 'accepted';

        DB::transaction(function () use ($iar, $data, $status) {
            $iar->update([
                'quantity_accepted' => $data['quantity_accepted'],
                'delivery_type'     => $data['delivery_type'],
                'remarks'           => $data['remarks'] ?? null,
                'status'            => $status,
                'inspected_by'      => Auth::id(),
                'inspected_at'      => now(),
            ]);

            // Add accepted quantity to inventory
            $po   = $iar->purchaseOrder;
            $desc = $iar->item_description;

            $item = InventoryItem::where('name', $desc)->first();
            if ($item) {
                $item->increment('quantity', $data['quantity_accepted']);
            } else {
                InventoryItem::create([
                    'name'          => $desc,
                    'category'      => $po->category ?? 'Others',
                    'unit'          => $po->unit ?? 'pcs',
                    'quantity'      => $data['quantity_accepted'],
                    'reorder_level' => 10,
                    'created_by'    => Auth::id(),
                ]);
            }
        });

        return back()->with('success', 'IAR accepted and inventory updated.');
    }

    public function reject(Iar $iar)
    {
        $iar->update([
            'status'       => 'rejected',
            'inspected_by' => Auth::id(),
            'inspected_at' => now(),
        ]);
        return back()->with('success', 'IAR rejected.');
    }

}