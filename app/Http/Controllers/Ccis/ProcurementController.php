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
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Procurement (PR → PO → IAR → RIS) belongs to CCIS end-to-end, same as
// PPMP: CCIS initiates every stage, Admin/Supply Office only views,
// approves, or rejects. The Purchase Request itself is CCIS's item
// request (Ccis\RequestController / "Purchase Requests" page) — a PO is
// raised here for whatever part of it the Supply Office couldn't fill
// from stock. The one exception is IAR's actual inspection
// verdict (accept/reject), which stays Admin — CCIS can't inspect a
// delivery it never physically receives, but it DOES confirm the PO
// arrived, which is what generates the IAR for Admin to inspect.
class ProcurementController extends Controller
{
    private const TABS = ['purchase-requests', 'purchase-orders', 'inspections', 'requisitions'];

    private function departmentId(): int
    {
        return Auth::user()->department_id
            ?? Department::firstOrCreate(
                ['name' => 'CCIS'],
                ['description' => 'College of Computing and Information Sciences']
            )->id;
    }

    public function index(Request $request, string $tab = 'purchase-requests')
    {
        if (!in_array($tab, self::TABS, true)) {
            abort(404);
        }

        $data = match ($tab) {
            // Purchase Requests = CCIS's item requests (+ Activity Designs);
            // RequestController handles their submit/agree/chat actions.
            'purchase-requests' => app(RequestController::class)->listingData(),
            'purchase-orders'   => $this->purchaseOrdersData(),
            'inspections'       => $this->inspectionsData(),
            'requisitions'      => $this->requisitionsData(),
        };

        return view('ccis.procurement', array_merge(['tab' => $tab], $data));
    }

    private function purchaseOrdersData(): array
    {
        $pos = PurchaseOrder::where('created_by', Auth::id())->with(['approver', 'iar', 'itemRequest'])->latest()->paginate(15);

        // This CCIS user's own Purchase Requests that stock couldn't fully
        // cover and that don't have a PO yet — offered as the source when
        // creating a PO.
        $availablePrs = $this->procurableRequests()->get()
            ->filter(fn(ItemRequest $r) => $r->procurementShortfall() > 0)
            ->values();

        $totalPo    = PurchaseOrder::where('created_by', Auth::id())->count();
        $pending    = PurchaseOrder::where('created_by', Auth::id())->where('status', 'pending')->count();
        $processing = PurchaseOrder::where('created_by', Auth::id())->where('status', 'processing')->count();
        $delivered  = PurchaseOrder::where('created_by', Auth::id())->where('status', 'delivered')->count();
        $cancelled  = PurchaseOrder::where('created_by', Auth::id())->whereIn('status', ['cancelled', 'rejected'])->count();

        return compact('pos', 'availablePrs', 'totalPo', 'pending', 'processing', 'delivered', 'cancelled');
    }

    private function inspectionsData(): array
    {
        // POs this CCIS user created, delivered, but not yet confirmed
        // (i.e. no IAR generated yet) — these need a "Confirm Delivery" tap.
        $awaitingConfirmation = PurchaseOrder::where('created_by', Auth::id())
            ->where('status', 'delivered')
            ->where('iar_generated', false)
            ->latest()->get();

        $iars = Iar::where('created_by', Auth::id())->with(['purchaseOrder.itemRequest', 'inspector', 'requisitions'])->latest()->paginate(15);

        $totalIar      = Iar::where('created_by', Auth::id())->count();
        $forInspection = Iar::where('created_by', Auth::id())->where('status', 'for_inspection')->count();
        $accepted      = Iar::where('created_by', Auth::id())->where('status', 'accepted')->count();
        $rejected      = Iar::where('created_by', Auth::id())->where('status', 'rejected')->count();

        return compact('awaitingConfirmation', 'iars', 'totalIar', 'forInspection', 'accepted', 'rejected');
    }

    private function requisitionsData(): array
    {
        $ris      = Ris::where('requested_by', Auth::id())->with(['inventoryItem', 'itemRequest'])->latest()->paginate(15);
        $items    = InventoryItem::where('quantity', '>', 0)->orderBy('name')->get();
        $totalRis = Ris::where('requested_by', Auth::id())->count();
        $pending  = Ris::where('requested_by', Auth::id())->where('status', 'pending')->count();
        $issued   = Ris::where('requested_by', Auth::id())->where('status', 'issued')->count();
        $denied   = Ris::where('requested_by', Auth::id())->where('status', 'denied')->count();
        $toConfirm = Ris::where('requested_by', Auth::id())->where('status', 'issued')->whereNull('received_at')->count();

        return compact('ris', 'items', 'totalRis', 'pending', 'issued', 'denied', 'toConfirm');
    }

    private function notifyAdmins(string $type, string $title, string $message, string $link): void
    {
        User::where('role', 'admin')->where('status', 'active')->get()
            ->each(fn($u) => Notification::notifyUser(
                userId:  $u->id,
                type:    $type,
                title:   $title,
                message: $message,
                link:    $link
            ));
    }

    private function procurableRequests()
    {
        return ItemRequest::where('requester_id', Auth::id())
            // approved = every new PR; the rest = legacy stock-flow leftovers
            ->whereIn('status', ['approved', 'disapproved', 'cancelled', 'partial_agreed'])
            ->where('po_generated', false)
            ->latest();
    }

    // ── Create a Purchase Order — no cost/supplier input, CCIS doesn't
    // have supplier pricing visibility. Admin fills that in on approval. ──
    public function storePo(Request $request)
    {
        // A PO is always raised from an approved Purchase Request — its item,
        // category, unit and quantity come from that PR, not free text.
        $data = $request->validate([
            'item_request_id' => 'required|integer',
            'delivery_terms'  => 'nullable|string|max:255',
            'remarks'         => 'nullable|string',
        ], ['item_request_id.required' => 'Choose the approved Purchase Request this PO is for.']);

        $source = $this->procurableRequests()->find($data['item_request_id']);
        if (!$source || $source->procurementShortfall() < 1) {
            return back()->withErrors(['item_request_id' => 'That Purchase Request cannot be ordered — it is not approved yet or already has a PO.'])->withInput();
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

        $this->notifyAdmins(
            'pr_submitted',
            'New Purchase Order',
            Auth::user()->name . ' submitted a purchase order for "' . $po->item_description . '"'
                . ' (from ' . $source->pr_no . ') for review.',
            '/admin/procurement/purchase-orders'
        );

        return back()->with('success', 'Purchase Order submitted for Supply Office review.');
    }

    // ── Edit a PO the Supply Office hasn't reviewed yet. Only delivery
    // terms and remarks — item, unit and quantity come from the PR. ──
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

        $poNo = 'PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT);
        $this->notifyAdmins(
            'pr_submitted',
            'Purchase Order Updated',
            Auth::user()->name . ' updated ' . $poNo . ' ("' . $po->item_description . '") before review.',
            '/admin/procurement/purchase-orders'
        );

        return back()->with('success', $poNo . ' updated.');
    }

    // ── CCIS confirms a delivered PO arrived — this generates the IAR
    // for Admin to inspect. Mirrors RequestController::confirmReceived. ──
    public function generateIar(PurchaseOrder $po)
    {
        if ((int) $po->created_by !== (int) Auth::id()) {
            abort(403);
        }

        if ($po->status !== 'delivered') {
            return back()->with('error', 'This PO has not been marked delivered yet.');
        }

        if ($po->iar_generated) {
            return back()->with('error', 'Delivery for this PO has already been confirmed.');
        }

        Iar::create([
            'purchase_order_id'  => $po->id,
            'item_description'   => $po->item_description,
            'quantity_delivered' => $po->quantity,
            'status'             => 'for_inspection',
            'created_by'         => Auth::id(),
        ]);

        $po->update(['iar_generated' => true]);

        $this->notifyAdmins(
            'pr_submitted',
            'Delivery Confirmed — Ready for Inspection',
            Auth::user()->name . ' confirmed receipt of PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT) . ' ("' . $po->item_description . '"). Please inspect.',
            '/admin/procurement/inspections'
        );

        return back()->with('success', 'Delivery confirmed — the Supply Office will inspect it next.');
    }

    // ── Create a Requisition/Issue Slip ───────────────
    public function storeRis(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id'  => 'required|exists:inventory_items,id',
            'quantity_requested' => 'required|integer|min:1',
            'purpose'            => 'required|string',
            'remarks'            => 'nullable|string',
        ]);

        $data['department_id'] = $this->departmentId();
        $data['requested_by']  = Auth::id();
        $data['status']        = 'pending';
        $ris = Ris::create($data);

        $this->notifyAdmins(
            'pr_submitted',
            'New Requisition',
            Auth::user()->name . ' submitted a requisition for "' . ($ris->inventoryItem->name ?? 'an item') . '".',
            '/admin/procurement/requisitions'
        );

        return back()->with('success', 'Requisition submitted successfully.');
    }

    // ── IAR accepted → CCIS requests its issue. Creates the RIS for the
    // accepted quantity, linked back to the IAR and its Purchase Request. ──
    public function requestRisFromIar(Iar $iar)
    {
        abort_if((int) $iar->created_by !== (int) Auth::id(), 403);
        $iar->load(['purchaseOrder.itemRequest', 'requisitions']);

        if (!$iar->isAccepted()) {
            return back()->with('error', 'Only an accepted delivery can be requested for issue.');
        }
        if ($iar->activeRis()) {
            return back()->with('error', 'An issue has already been requested for this delivery.');
        }

        $pr     = $iar->purchaseOrder?->itemRequest;
        $itemId = $pr?->inventory_item_id
               ?? InventoryItem::where('name', $iar->item_description)->value('id');
        if (!$itemId) {
            return back()->with('error', 'The accepted item could not be found in the Supply Office inventory.');
        }

        $ris = Ris::create([
            'inventory_item_id'  => $itemId,
            'department_id'      => $pr?->department_id ?? $this->departmentId(),
            'item_request_id'    => $pr?->id,
            'iar_id'             => $iar->id,
            'requested_by'       => Auth::id(),
            'quantity_requested' => (int) $iar->quantity_accepted,
            'purpose'            => $pr->purpose ?? ('Issue of IAR-' . str_pad($iar->id, 4, '0', STR_PAD_LEFT)),
            'status'             => 'pending',
        ]);

        $this->notifyAdmins(
            'pr_submitted',
            'New Requisition',
            Auth::user()->name . ' requested issue of ' . $ris->quantity_requested . ' "' . $iar->item_description . '"'
                . ($pr ? ' for ' . $pr->pr_no : '') . ' (' . $ris->ris_no . ').',
            '/admin/procurement/requisitions'
        );

        return back()->with('success', $ris->ris_no . ' submitted — the Supply Office will issue the items next.');
    }

    // ── CCIS confirms it physically received an issued RIS. This is the
    // last step of a PR: credits "My Inventory" and closes the PR. ──
    public function confirmRisReceived(Ris $ris)
    {
        abort_if((int) $ris->requested_by !== (int) Auth::id(), 403);

        if (!$ris->isAwaitingReceipt()) {
            return back()->with('error', 'This requisition is not waiting for your confirmation.');
        }

        DB::transaction(function () use ($ris) {
            $ris->update(['received_at' => now()]);

            DepartmentInventory::addStock($ris->department_id, $ris->inventory_item_id, (int) $ris->quantity_issued);

            $ris->itemRequest?->update([
                'delivered_at'          => $ris->issued_at,
                'delivered_by'          => $ris->issued_by,
                'confirmed_received_at' => now(),
            ]);
        });

        $this->notifyAdmins(
            'pr_approved',
            'Receipt Confirmed by CCIS',
            Auth::user()->name . ' confirmed receipt of ' . $ris->ris_no
                . ($ris->itemRequest ? ' (' . $ris->itemRequest->pr_no . ' completed)' : '') . '.',
            '/admin/procurement/requisitions'
        );

        return back()->with('success', 'Receipt confirmed — the items are now in My Inventory.'
            . ($ris->itemRequest ? ' ' . $ris->itemRequest->pr_no . ' is complete.' : ''));
    }

    // ── Print views — CCIS can print its own documents. Reuses the Admin
    // print templates (standalone pages, no admin layout), but checks
    // ownership here since the admin.*.print routes are admin-only. ──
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
