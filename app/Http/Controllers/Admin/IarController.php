<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Iar;
use App\Models\InventoryItem;
use App\Models\Notification;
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
        // Guard against a double submit adding the stock twice.
        if ($iar->status !== 'for_inspection') {
            return back()->with('error', 'This IAR has already been inspected.');
        }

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

            // Add accepted quantity to Supply Office stock — into the PR's
            // own catalog item when there is one (the PO description may
            // differ), else matched/created by name. It leaves stock again
            // when the RIS for it is issued.
            $po   = $iar->purchaseOrder;
            $desc = $iar->item_description;

            $item = InventoryItem::find($po?->itemRequest?->inventory_item_id)
                 ?? InventoryItem::where('name', $desc)->first();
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

        $this->notifyCreator($iar, 'pr_approved', 'Delivery Accepted',
            $this->iarNo($iar) . ' ("' . $iar->item_description . '") passed inspection — '
            . $data['quantity_accepted'] . ' of ' . $iar->quantity_delivered . ' accepted'
            . ($status === 'partial' ? ' (partial delivery).' : '.')
            . ' Next: request its issue (RIS) so it can be released to you.');

        return back()->with('success', 'IAR accepted and inventory updated.');
    }

    public function reject(Iar $iar)
    {
        if ($iar->status !== 'for_inspection') {
            return back()->with('error', 'This IAR has already been inspected.');
        }

        $iar->update([
            'status'       => 'rejected',
            'inspected_by' => Auth::id(),
            'inspected_at' => now(),
        ]);

        // Delivery failed — the PR needs a new PO (supplier re-delivery).
        if ($requestId = $iar->purchaseOrder?->item_request_id) {
            \App\Models\ItemRequest::where('id', $requestId)->update(['po_generated' => false]);
        }

        $this->notifyCreator($iar, 'pr_rejected', 'Delivery Rejected',
            $this->iarNo($iar) . ' ("' . $iar->item_description . '") failed inspection and was rejected by the Supply Office. '
            . 'You can raise a new Purchase Order for it.');

        return back()->with('success', 'IAR rejected.');
    }

    private function iarNo(Iar $iar): string
    {
        return 'IAR-' . str_pad($iar->id, 4, '0', STR_PAD_LEFT);
    }

    // CCIS confirmed the delivery that generated this IAR — tell them the verdict.
    private function notifyCreator(Iar $iar, string $type, string $title, string $message): void
    {
        if (!$iar->created_by) {
            return;
        }

        Notification::notifyUser(
            userId:  $iar->created_by,
            type:    $type,
            title:   $title,
            message: $message,
            link:    '/ccis/procurement/inspections'
        );
    }

}