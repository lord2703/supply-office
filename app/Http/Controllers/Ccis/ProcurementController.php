<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Iar;
use App\Models\InventoryItem;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Ris;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Procurement (PR → PO → IAR → RIS) belongs to CCIS end-to-end, same as
// PPMP: CCIS initiates every stage, Admin/Supply Office only views,
// approves, or rejects. The one exception is IAR's actual inspection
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
            'purchase-requests' => $this->purchaseRequestsData(),
            'purchase-orders'   => $this->purchaseOrdersData(),
            'inspections'       => $this->inspectionsData(),
            'requisitions'      => $this->requisitionsData(),
        };

        return view('ccis.procurement', array_merge(['tab' => $tab], $data));
    }

    private function purchaseRequestsData(): array
    {
        $prs      = PurchaseRequest::where('created_by', Auth::id())->with('approver')->latest()->paginate(15);
        $items    = InventoryItem::orderBy('name')->get(['id', 'name', 'category', 'unit']);
        $totalPr  = PurchaseRequest::where('created_by', Auth::id())->count();
        $pending  = PurchaseRequest::where('created_by', Auth::id())->where('status', 'pending')->count();
        $approved = PurchaseRequest::where('created_by', Auth::id())->where('status', 'approved')->count();
        $rejected = PurchaseRequest::where('created_by', Auth::id())->where('status', 'rejected')->count();

        return compact('prs', 'items', 'totalPr', 'pending', 'approved', 'rejected');
    }

    private function purchaseOrdersData(): array
    {
        $pos = PurchaseOrder::where('created_by', Auth::id())->with('approver')->latest()->paginate(15);

        // Only this CCIS user's own approved PRs that haven't already
        // become a PO — offered as an optional link when creating a PO.
        $availablePrs = PurchaseRequest::where('created_by', Auth::id())
            ->where('status', 'approved')
            ->where('po_generated', false)
            ->get();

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

    // ── Create a Purchase Request — no cost input, CCIS doesn't have
    // supplier pricing visibility. Admin fills that in on approval. ──
    public function storePr(Request $request)
    {
        $data = $request->validate([
            'items'                     => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity'          => 'required|integer|min:1',

            'quarter'     => 'required|in:Q1,Q2,Q3,Q4',
            'fiscal_year' => 'required|integer|min:2020',
            'remarks'     => 'nullable|string|max:500',
        ]);

        foreach ($data['items'] as $line) {
            $item = InventoryItem::findOrFail($line['inventory_item_id']);

            PurchaseRequest::create([
                'item_description' => $item->name,
                'category'         => $item->category,
                'unit'             => $item->unit,
                'quantity'         => $line['quantity'],
                'estimated_cost'   => 0,
                'quarter'          => $data['quarter'],
                'fiscal_year'      => $data['fiscal_year'],
                'remarks'          => $data['remarks'] ?? null,
                'created_by'       => Auth::id(),
                'status'           => 'pending',
            ]);
        }

        $count = count($data['items']);
        $this->notifyAdmins(
            'pr_submitted',
            'New Purchase Request',
            Auth::user()->name . ' submitted ' . $count . ' purchase request' . ($count > 1 ? 's' : '') . ' for review.',
            '/admin/procurement'
        );

        return back()->with('success', $count > 1
            ? "{$count} Purchase Requests submitted for Supply Office review."
            : 'Purchase Request submitted for Supply Office review.');
    }

    // ── Create a Purchase Order — no cost/supplier input, same reasoning. ──
    public function storePo(Request $request)
    {
        $data = $request->validate([
            'purchase_request_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('purchase_requests', 'id')
                    ->where('created_by', Auth::id())
                    ->where('status', 'approved'),
            ],
            'item_description' => 'required|string|max:255',
            'category'         => 'required|string',
            'unit'             => 'required|string',
            'quantity'         => 'required|integer|min:1',
            'delivery_terms'   => 'nullable|string|max:255',
            'remarks'          => 'nullable|string',
        ]);

        $po = PurchaseOrder::create([
            'purchase_request_id' => $data['purchase_request_id'] ?? null,
            'item_description'    => $data['item_description'],
            'category'            => $data['category'],
            'unit'                => $data['unit'],
            'quantity'            => $data['quantity'],
            'unit_cost'           => 0,
            'total_cost'          => 0,
            'delivery_terms'      => $data['delivery_terms'] ?? null,
            'remarks'             => $data['remarks'] ?? null,
            'status'              => 'pending',
            'created_by'          => Auth::id(),
        ]);

        if (!empty($data['purchase_request_id'])) {
            PurchaseRequest::where('id', $data['purchase_request_id'])->update(['po_generated' => true]);
        }

        $this->notifyAdmins(
            'pr_submitted',
            'New Purchase Order',
            Auth::user()->name . ' submitted a purchase order for "' . $po->item_description . '" for review.',
            '/admin/procurement/purchase-orders'
        );

        return back()->with('success', 'Purchase Order submitted for Supply Office review.');
    }

    // ── CCIS confirms a delivered PO arrived — this generates the IAR
    // for Admin to inspect. Mirrors RequestController::confirmReceived. ──
    public function generateIar(PurchaseOrder $po)
    {
        if ($po->created_by !== Auth::id()) {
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
            '/admin/iar'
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
            '/admin/ris'
        );

        return back()->with('success', 'Requisition submitted successfully.');
    }
}