<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Iar;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\Ris;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        $iars = Iar::where('created_by', Auth::id())->with(['purchaseOrder', 'inspector'])->latest()->paginate(15);

        $totalIar      = Iar::where('created_by', Auth::id())->count();
        $forInspection = Iar::where('created_by', Auth::id())->where('status', 'for_inspection')->count();
        $accepted      = Iar::where('created_by', Auth::id())->where('status', 'accepted')->count();
        $rejected      = Iar::where('created_by', Auth::id())->where('status', 'rejected')->count();

        return compact('awaitingConfirmation', 'iars', 'totalIar', 'forInspection', 'accepted', 'rejected');
    }

    private function requisitionsData(): array
    {
        $ris      = Ris::where('requested_by', Auth::id())->latest()->paginate(15);
        $items    = InventoryItem::where('quantity', '>', 0)->orderBy('name')->get();
        $totalRis = Ris::where('requested_by', Auth::id())->count();
        $pending  = Ris::where('requested_by', Auth::id())->where('status', 'pending')->count();
        $issued   = Ris::where('requested_by', Auth::id())->where('status', 'issued')->count();
        $denied   = Ris::where('requested_by', Auth::id())->where('status', 'denied')->count();

        return compact('ris', 'items', 'totalRis', 'pending', 'issued', 'denied');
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
            ->whereIn('status', ['disapproved', 'cancelled', 'partial_agreed'])
            ->where('po_generated', false)
            ->latest();
    }

    // ── Create a Purchase Order — no cost/supplier input, CCIS doesn't
    // have supplier pricing visibility. Admin fills that in on approval. ──
    public function storePo(Request $request)
    {
        $data = $request->validate([
            'item_request_id'  => 'nullable|integer',
            'item_description' => 'required|string|max:255',
            'category'         => 'required|string',
            'unit'             => 'required|string',
            'quantity'         => 'required|integer|min:1',
            'delivery_terms'   => 'nullable|string|max:255',
            'remarks'          => 'nullable|string',
        ]);

        $source = null;
        if (!empty($data['item_request_id'])) {
            $source = $this->procurableRequests()->find($data['item_request_id']);
            if (!$source || $source->procurementShortfall() < 1) {
                return back()->withErrors(['item_request_id' => 'That Purchase Request cannot be ordered — it was already supplied from stock or already has a PO.'])->withInput();
            }
        }

        $po = PurchaseOrder::create([
            'item_request_id'  => $source?->id,
            'item_description' => $data['item_description'],
            'category'         => $data['category'],
            'unit'             => $data['unit'],
            'quantity'         => $data['quantity'],
            'unit_cost'        => 0,
            'total_cost'       => 0,
            'delivery_terms'   => $data['delivery_terms'] ?? null,
            'remarks'          => $data['remarks'] ?? null,
            'status'           => 'pending',
            'created_by'       => Auth::id(),
        ]);

        $source?->update(['po_generated' => true]);

        $this->notifyAdmins(
            'pr_submitted',
            'New Purchase Order',
            Auth::user()->name . ' submitted a purchase order for "' . $po->item_description . '"'
                . ($source ? ' (from ' . $source->pr_no . ')' : '') . ' for review.',
            '/admin/procurement/purchase-orders'
        );

        return back()->with('success', 'Purchase Order submitted for Supply Office review.');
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
