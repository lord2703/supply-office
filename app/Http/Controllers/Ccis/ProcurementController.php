<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentInventory;
use App\Models\Iar;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\Ris;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// CCIS procurement: raise POs from approved Purchase Requests, inspect
// deliveries (IAR), request issues (RIS), confirm receipt and print.
// Actions that move stock or create the next document lock their row and
// re-check its status, so they apply only once.
class ProcurementController extends Controller
{
    private const TABS = ['purchase-requests', 'purchase-orders', 'inspections', 'requisitions'];

    public function index(Request $request, string $tab = 'purchase-requests')
    {
        if (!in_array($tab, self::TABS, true)) {
            abort(404);
        }

        $data = match ($tab) {
            // The Purchase Request tab's data comes from RequestController.
            'purchase-requests' => app(RequestController::class)->listingData(),
            'purchase-orders'   => $this->purchaseOrdersData(),
            'inspections'       => $this->inspectionsData(),
            'requisitions'      => $this->requisitionsData(),
        };

        return view('ccis.procurement', array_merge(['tab' => $tab], $data));
    }

    private function purchaseOrdersData(): array
    {
        $mine = fn() => PurchaseOrder::where('created_by', Auth::id());

        $pos = $mine()->with(['approver', 'iar', 'itemRequest'])->latest()->paginate(Setting::perPage());

        // Approved Purchase Requests without a PO, offered in the New PO form.
        $availablePrs = $this->procurableRequests()->get()
            ->filter(fn(ItemRequest $r) => $r->procurementShortfall() > 0)
            ->values();

        $totalPo    = $mine()->count();
        $pending    = $mine()->where('status', 'pending')->count();
        $processing = $mine()->where('status', 'processing')->count();
        $delivered  = $mine()->where('status', 'delivered')->count();
        $cancelled  = $mine()->whereIn('status', ['cancelled', 'rejected'])->count();

        return compact('pos', 'availablePrs', 'totalPo', 'pending', 'processing', 'delivered', 'cancelled');
    }

    private function inspectionsData(): array
    {
        $mine = fn() => Iar::where('created_by', Auth::id());

        $iars = $mine()->with(['purchaseOrder.itemRequest', 'inspector', 'requisitions'])->latest()->paginate(Setting::perPage());

        $totalIar      = $mine()->count();
        $forInspection = $mine()->where('status', 'for_inspection')->count();
        $accepted      = $mine()->where('status', 'accepted')->count();
        $rejected      = $mine()->where('status', 'rejected')->count();

        return compact('iars', 'totalIar', 'forInspection', 'accepted', 'rejected');
    }

    private function requisitionsData(): array
    {
        $mine = fn() => Ris::where('requested_by', Auth::id());

        $ris       = $mine()->with(['inventoryItem', 'itemRequest'])->latest()->paginate(Setting::perPage());
        $items     = InventoryItem::where('quantity', '>', 0)->orderBy('name')->get();
        $totalRis  = $mine()->count();
        $pending   = $mine()->where('status', 'pending')->count();
        $issued    = $mine()->where('status', 'issued')->count();
        $denied    = $mine()->where('status', 'denied')->count();
        $toConfirm = $mine()->where('status', 'issued')->whereNull('received_at')->count();

        return compact('ris', 'items', 'totalRis', 'pending', 'issued', 'denied', 'toConfirm');
    }

    private function procurableRequests()
    {
        return ItemRequest::where('requester_id', Auth::id())
            // 'approved' is the normal case; the others are old stock-flow requests
            ->whereIn('status', ['approved', 'disapproved', 'cancelled', 'partial_agreed'])
            ->where('po_generated', false)
            ->latest();
    }

    // Raise a Purchase Order from an approved Purchase Request. The Supply
    // Office sets the cost when it approves the PO.
    public function storePo(Request $request)
    {
        // Item, category, unit and quantity are copied from the Purchase Request.
        $data = $request->validate([
            'item_request_id' => 'required|integer',
            'delivery_terms'  => 'nullable|string|max:255',
            'remarks'         => 'nullable|string|max:1000',
        ], ['item_request_id.required' => 'Choose the approved Purchase Request this PO is for.']);

        $po = DB::transaction(function () use ($data) {
            $source = $this->procurableRequests()->lockForUpdate()->find($data['item_request_id']);
            if (!$source || $source->procurementShortfall() < 1) {
                return null;
            }

            $po = PurchaseOrder::create([
                'item_request_id'  => $source->id,
                'item_description' => $source->item_description,
                'category'         => $source->category,
                'unit'             => $source->unit,
                'quantity'         => $source->procurementShortfall(),
                'unit_cost'        => 0,
                'total_cost'       => 0,
                'delivery_terms'   => $data['delivery_terms'] ?? null,
                'remarks'          => $data['remarks'] ?? null,
                'status'           => 'pending',
                'created_by'       => Auth::id(),
            ]);

            $source->update(['po_generated' => true]);

            return $po->setRelation('itemRequest', $source);
        });

        if (!$po) {
            return back()->withErrors(['item_request_id' => 'That Purchase Request cannot be ordered — it is not approved yet or already has a PO.'])->withInput();
        }

        Notification::notifyAdmins(
            'pr_submitted',
            'New Purchase Order',
            Auth::user()->name . ' submitted ' . $po->po_no . ' for "' . $po->item_description . '"'
                . ' (from ' . $po->itemRequest->pr_no . ') for review.',
            '/admin/procurement/purchase-orders'
        );

        return back()->with('success', $po->po_no . ' submitted for Supply Office review.');
    }

    // Edit the delivery terms and remarks of a PO that is still pending.
    public function updatePo(Request $request, PurchaseOrder $po)
    {
        abort_if((int) $po->created_by !== (int) Auth::id(), 403);

        if ($po->status !== 'pending') {
            return back()->with('error', 'This purchase order has already been reviewed and can no longer be edited.');
        }

        $data = $request->validate([
            'delivery_terms' => 'nullable|string|max:255',
            'remarks'        => 'nullable|string|max:1000',
        ]);

        $po->update([
            'delivery_terms' => $data['delivery_terms'] ?? null,
            'remarks'        => $data['remarks'] ?? null,
        ]);

        Notification::notifyAdmins(
            'pr_submitted',
            'Purchase Order Updated',
            Auth::user()->name . ' updated ' . $po->po_no . ' ("' . $po->item_description . '") before review.',
            '/admin/procurement/purchase-orders'
        );

        return back()->with('success', $po->po_no . ' updated.');
    }

    // Accept a delivery after inspection. The accepted quantity is added to
    // Supply Office stock and later issued to CCIS through an RIS.
    public function acceptIar(Request $request, Iar $iar)
    {
        abort_if((int) $iar->created_by !== (int) Auth::id(), 403);

        if ($iar->status !== 'for_inspection') {
            return back()->with('error', $iar->iar_no . ' has already been inspected.');
        }

        $data = $request->validate([
            'quantity_accepted' => 'required|integer|min:1|max:' . $iar->quantity_delivered,
            'remarks'           => 'nullable|string|max:1000',
        ]);

        $partial = (int) $data['quantity_accepted'] < (int) $iar->quantity_delivered;

        $accepted = DB::transaction(function () use ($iar, $data, $partial) {
            // Lock and re-check the IAR so stock is added only once.
            $iar = Iar::lockForUpdate()->find($iar->id);
            if (!$iar || $iar->status !== 'for_inspection') {
                return false;
            }

            $iar->update([
                'quantity_accepted' => $data['quantity_accepted'],
                'delivery_type'     => $partial ? 'partial' : 'complete',
                'remarks'           => $data['remarks'] ?? null,
                'status'            => $partial ? 'partial' : 'accepted',
                'inspected_by'      => Auth::id(),
                'inspected_at'      => now(),
            ]);

            // Add to the Purchase Request's catalog item, or match/create one by name.
            $po   = $iar->purchaseOrder;
            $item = InventoryItem::find($po?->itemRequest?->inventory_item_id)
                 ?? InventoryItem::where('name', $iar->item_description)->first();
            if ($item) {
                $item->increment('quantity', $data['quantity_accepted']);
            } else {
                InventoryItem::create([
                    'name'          => $iar->item_description,
                    'category'      => $po->category ?? 'Others',
                    'unit'          => $po->unit ?? 'pcs',
                    'quantity'      => $data['quantity_accepted'],
                    'reorder_level' => Setting::get('low_stock_threshold'),
                    'created_by'    => Auth::id(),
                ]);
            }

            return true;
        });

        if (!$accepted) {
            return back()->with('error', $iar->iar_no . ' has already been inspected.');
        }

        Notification::notifyAdmins(
            'pr_approved',
            'Delivery Accepted by CCIS',
            Auth::user()->name . ' inspected and accepted ' . $iar->iar_no . ' ("' . $iar->item_description . '") — '
                . $data['quantity_accepted'] . ' of ' . $iar->quantity_delivered . ($partial ? ' (partial).' : '.'),
            '/admin/procurement/inspections'
        );

        return back()->with('success', $iar->iar_no . ' accepted. Next: request its issue (RIS).');
    }

    public function rejectIar(Request $request, Iar $iar)
    {
        abort_if((int) $iar->created_by !== (int) Auth::id(), 403);

        $data = $request->validate([
            'rejection_reason' => 'nullable|string|max:1000',
        ]);
        $reason = trim($data['rejection_reason'] ?? '');

        $rejected = DB::transaction(function () use ($iar, $reason) {
            $iar = Iar::lockForUpdate()->find($iar->id);
            if (!$iar || $iar->status !== 'for_inspection') {
                return false;
            }

            $iar->update([
                'status'           => 'rejected',
                'rejection_reason' => $reason !== '' ? $reason : null,
                'inspected_by'     => Auth::id(),
                'inspected_at'     => now(),
            ]);

            return true;
        });

        if (!$rejected) {
            return back()->with('error', $iar->iar_no . ' has already been inspected.');
        }

        Notification::notifyAdmins(
            'pr_rejected',
            'Delivery Rejected by CCIS',
            Auth::user()->name . ' rejected ' . $iar->iar_no . ' ("' . $iar->item_description . '")'
                . ($reason !== '' ? ': ' . $reason : '.') . ' Please redeliver the correct item.',
            '/admin/procurement/inspections'
        );

        return back()->with('success', $iar->iar_no . ' rejected — the Supply Office has been told to redeliver.');
    }

    // Request items the Supply Office already has in stock.
    public function storeRis(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id'  => 'required|exists:inventory_items,id',
            'quantity_requested' => 'required|integer|min:1',
            'purpose'            => 'required|string|max:500',
            'remarks'            => 'nullable|string|max:1000',
        ]);

        $data['department_id'] = Department::ccisId();
        $data['requested_by']  = Auth::id();
        $data['status']        = 'pending';
        $ris = Ris::create($data);

        Notification::notifyAdmins(
            'pr_submitted',
            'New Requisition',
            Auth::user()->name . ' submitted ' . $ris->ris_no . ' for "' . ($ris->inventoryItem->name ?? 'an item') . '".',
            '/admin/procurement/requisitions'
        );

        return back()->with('success', $ris->ris_no . ' submitted successfully.');
    }

    // Create an RIS for the accepted quantity of an IAR.
    public function requestRisFromIar(Iar $iar)
    {
        abort_if((int) $iar->created_by !== (int) Auth::id(), 403);

        $result = DB::transaction(function () use ($iar) {
            $iar = Iar::lockForUpdate()->find($iar->id);
            $iar?->load(['purchaseOrder.itemRequest', 'requisitions']);

            if (!$iar || !$iar->isAccepted()) {
                return 'Only an accepted delivery can be requested for issue.';
            }
            if ($iar->activeRis()) {
                return 'An issue has already been requested for this delivery.';
            }

            $pr     = $iar->purchaseOrder?->itemRequest;
            $itemId = $pr?->inventory_item_id
                   ?? InventoryItem::where('name', $iar->item_description)->value('id');
            if (!$itemId) {
                return 'The accepted item could not be found in the Supply Office inventory.';
            }

            return Ris::create([
                'inventory_item_id'  => $itemId,
                'department_id'      => $pr?->department_id ?? Department::ccisId(),
                'item_request_id'    => $pr?->id,
                'iar_id'             => $iar->id,
                'requested_by'       => Auth::id(),
                'quantity_requested' => (int) $iar->quantity_accepted,
                'purpose'            => $pr->purpose ?? ('Issue of ' . $iar->iar_no),
                'status'             => 'pending',
            ])->setRelation('itemRequest', $pr);
        });

        if (is_string($result)) {
            return back()->with('error', $result);
        }

        $ris = $result;
        Notification::notifyAdmins(
            'pr_submitted',
            'New Requisition',
            Auth::user()->name . ' requested issue of ' . $ris->quantity_requested . ' "' . $iar->item_description . '"'
                . ($ris->itemRequest ? ' for ' . $ris->itemRequest->pr_no : '') . ' (' . $ris->ris_no . ').',
            '/admin/procurement/requisitions'
        );

        return back()->with('success', $ris->ris_no . ' submitted — the Supply Office will issue the items next.');
    }

    // Confirm receipt of an issued RIS: add the items to My Inventory and
    // complete the Purchase Request.
    public function confirmRisReceived(Ris $ris)
    {
        abort_if((int) $ris->requested_by !== (int) Auth::id(), 403);

        $confirmed = DB::transaction(function () use ($ris) {
            // Lock and re-check the RIS so My Inventory is credited only once.
            $ris = Ris::lockForUpdate()->find($ris->id);
            if (!$ris || !$ris->isAwaitingReceipt()) {
                return false;
            }

            $ris->update(['received_at' => now()]);

            DepartmentInventory::addStock((int) $ris->department_id, (int) $ris->inventory_item_id, (int) $ris->quantity_issued);

            $ris->itemRequest?->update([
                'delivered_at'          => $ris->issued_at,
                'delivered_by'          => $ris->issued_by,
                'confirmed_received_at' => now(),
            ]);

            return true;
        });

        if (!$confirmed) {
            return back()->with('error', 'This requisition is not waiting for your confirmation.');
        }

        $ris->load('itemRequest');
        Notification::notifyAdmins(
            'pr_approved',
            'Receipt Confirmed by CCIS',
            Auth::user()->name . ' confirmed receipt of ' . $ris->ris_no
                . ($ris->itemRequest ? ' (' . $ris->itemRequest->pr_no . ' completed)' : '') . '.',
            '/admin/procurement/requisitions'
        );

        return back()->with('success', 'Receipt confirmed — the items are now in My Inventory.'
            . ($ris->itemRequest ? ' ' . $ris->itemRequest->pr_no . ' is complete.' : ''));
    }

    // Printable PO, IAR and RIS for the CCIS user who owns them.
    public function printPo(PurchaseOrder $po)
    {
        abort_if((int) $po->created_by !== (int) Auth::id(), 403);
        $po->load(['creator', 'approver']);
        return view('admin.prints.print-po', ['printPo' => $po]);
    }

    public function printIar(Iar $iar)
    {
        abort_if((int) $iar->created_by !== (int) Auth::id(), 403);
        $iar->load(['purchaseOrder', 'inspector']);
        return view('admin.prints.print-iar', ['printIar' => $iar]);
    }

    public function printRis(Ris $ris)
    {
        abort_if((int) $ris->requested_by !== (int) Auth::id(), 403);
        $ris->load(['inventoryItem', 'department', 'requestedBy', 'issuedBy']);
        return view('admin.prints.print-ris', ['printRis' => $ris]);
    }
}
