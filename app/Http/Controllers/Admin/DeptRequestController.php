<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\RequestMessage;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Handles CCIS's Purchase Requests (item requests). This is the two-party
// model — CCIS submits, Supply Office (admin) handles — the old
// separate "ppmp" reviewer role has been folded into admin.
class DeptRequestController extends Controller
{
    // The list lives in the Procurement page's "Purchase Request" tab now
    // (ProcurementController); this URL is kept so old links still land there.
    public function index()
    {
        return redirect()->route('admin.procurement.index', 'purchase-requests');
    }

    // Data for the Procurement page's Purchase Request tab.
    public static function listingData(): array
    {
        $requests = ItemRequest::with(['requester', 'inventoryItem', 'department', 'messages', 'purchaseOrders.iar.requisitions'])
            ->latest()->paginate(Setting::perPage());

        return compact('requests') + self::statCounts();
    }

    // ── Live JSON for stat-card polling ───────────────
    public function liveData()
    {
        return response()->json(self::statCounts() + [
            'offered' => ItemRequest::where('status', 'partial_offered')->count(),
        ]);
    }

    private static function statCounts(): array
    {
        return [
            'total'    => ItemRequest::count(),
            'pending'  => ItemRequest::awaitingDecision()->count(),
            'approved' => ItemRequest::where('status', 'approved')->count(),
            'closed'   => ItemRequest::whereIn('status', ['disapproved', 'cancelled'])->count(),
        ];
    }

    // ── Approve the Purchase Request (with the estimated unit cost) ──
    // No stock moves here: an approved PR goes on to PO → delivery →
    // IAR → RIS, and CCIS confirms receipt at the end.
    public function approve(Request $request, ItemRequest $req)
    {
        if ($req->status !== 'pending') {
            return back()->with('error', 'This request has already been handled.');
        }

        // The Supply Office owns pricing: it confirms (or sets, for custom
        // items) the estimated unit cost here. The actual cost is set when
        // the PO is approved (PurchaseOrderController::approve / updateCost).
        $data = $request->validate(
            ['unit_cost' => 'required|numeric|min:0'],
            ['unit_cost.required' => 'Enter the estimated unit cost for ' . $req->pr_no . '.']
        );

        if (!$this->transition($req, ['pending'], [
            'unit_cost'         => $data['unit_cost'],
            'quantity_approved' => $req->quantity_requested,
            'status'            => 'approved',
            'handled_by'        => Auth::id(),
            'handled_at'        => now(),
        ])) {
            return back()->with('error', 'This request has already been handled.');
        }

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_approved',
            title:   'Purchase Request Approved',
            message: $req->pr_no . ' ("' . $req->item_description . '") was approved. Next: raise a Purchase Order for it.',
            link:    '/ccis/procurement/purchase-requests'
        );

        return back()->with('success', $req->pr_no . ' approved — CCIS can now raise its Purchase Order.');
    }

    // ── Mark an approved/fulfilled request as delivered ──
    // Notifies CCIS, who then confirms actual physical receipt themselves
    // (RequestController::confirmReceived on the CCIS side).
    public function markDelivered(ItemRequest $req)
    {
        // Only for requests handled under the old from-stock flow — new PRs
        // are delivered through PO → IAR → RIS instead.
        if (!$req->legacy_stock_flow) {
            return back()->with('error', 'This request is delivered through its PO, IAR and RIS.');
        }
        // Locked and re-checked so a double submit can't deduct stock twice.
        $error = DB::transaction(function () use ($req) {
            $req = ItemRequest::lockForUpdate()->find($req->id);

            if (!$req || !in_array($req->status, ['approved', 'partial_agreed'], true)) {
                return 'Only approved or agreed-to requests can be marked delivered.';
            }
            if ($req->delivered_at) {
                return 'This item has already been marked delivered.';
            }

            // A full approval under the old flow already deducted stock. An
            // agreed partial offer never did — deduct the agreed quantity
            // now, as it physically leaves the Supply Office.
            if ($req->status === 'partial_agreed') {
                $item = $req->inventoryItem ? InventoryItem::lockForUpdate()->find($req->inventory_item_id) : null;
                if (!$item || $item->quantity < $req->quantity_approved) {
                    return 'Insufficient stock to deliver the agreed ' . $req->quantity_approved . ' ' . $req->unit
                        . '. Available: ' . ($item->quantity ?? 0) . '.';
                }

                $item->decrement('quantity', $req->quantity_approved);

                Transaction::create([
                    'inventory_item_id' => $item->id,
                    'department_id'     => $req->department_id ?? Department::ccisId(),
                    'processed_by'      => Auth::id(),
                    'quantity'          => $req->quantity_approved,
                    'recipient'         => $req->requester->name ?? 'Department',
                    'remarks'           => 'Partial request delivered: ' . $req->item_description,
                    'type'              => 'stock_out',
                ]);
            }

            $req->update([
                'delivered_at' => now(),
                'delivered_by' => Auth::id(),
            ]);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_approved',
            title:   'Item Delivered — Please Confirm Receipt',
            message: $req->quantity_approved . ' ' . $req->unit . ' of "' . $req->item_description
                     . '" has been delivered. Please confirm receipt in Purchase Requests.',
            link:    '/ccis/procurement/purchase-requests'
        );

        return back()->with('success', '"' . $req->item_description . '" marked as delivered — CCIS has been notified.');
    }

    // ── Disapprove the Purchase Request ────────────────
    public function disapprove(Request $request, ItemRequest $req)
    {
        $data = $request->validate(['message' => 'nullable|string|max:500']);

        if (!$this->transition($req, ['pending'], [
            'status'     => 'disapproved',
            'handled_by' => Auth::id(),
            'handled_at' => now(),
        ])) {
            return back()->with('error', 'This request has already been handled.');
        }

        if (!empty($data['message'])) {
            RequestMessage::create([
                'item_request_id' => $req->id,
                'sender_id'       => Auth::id(),
                'message'         => $data['message'],
                'sender_role'     => 'admin',
            ]);
        }

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_rejected',
            title:   'Purchase Request Disapproved',
            message: $req->pr_no . ' ("' . $req->item_description . '") was disapproved'
                     . (!empty($data['message']) ? '. Reason: ' . $data['message'] : '.'),
            link:    '/ccis/procurement/purchase-requests'
        );

        return back()->with('success', $req->pr_no . ' disapproved.');
    }

    // ── Admin sends a chat message ────────────────────
    public function message(Request $request, ItemRequest $req)
    {
        $request->validate(['message' => 'required|string|max:1000']);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => $request->message,
            'sender_role'     => 'admin',
        ]);

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_submitted',
            title:   'New Message from Supply Office',
            message: 'You have a new message about "' . $req->item_description . '" (' . $req->pr_no . ').',
            link:    '/ccis/procurement/purchase-requests'
        );

        return response()->json(['success' => true]);
    }

    // ── Get messages — admin sees the full ccis <-> admin
    // conversation (no internal-only layer anymore)
    public function getMessages(ItemRequest $req)
    {
        // Opening the thread = seen: mark CCIS's messages read (clears the
        // Chat badge) and the matching bell notifications too.
        $req->messages()->where('sender_role', '!=', 'admin')->where('is_read', false)->update(['is_read' => true]);
        Notification::markChatRead(Auth::id(), $req);

        $messages = $req->messages()->with('sender')->get();

        return response()->json(
            $messages->map(fn($m) => [
                'id'          => $m->id,
                'message'     => $m->message,
                'sender_role' => $m->sender_role,
                'sender_name' => $m->sender_role === 'admin' ? 'Supply Office' : ($m->sender->name ?? 'CCIS'),
                'time'        => $m->created_at->diffForHumans(),
            ])
        );
    }
}