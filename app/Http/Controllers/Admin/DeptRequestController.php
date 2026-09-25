<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\RequestMessage;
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
        $requests = ItemRequest::with(['requester', 'inventoryItem', 'department', 'messages', 'purchaseOrders'])
            ->latest()->paginate(15);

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
            'pending'  => ItemRequest::whereNotIn('status', ['approved', 'disapproved', 'cancelled'])->count(),
            'approved' => ItemRequest::where('status', 'approved')->count(),
            'closed'   => ItemRequest::whereIn('status', ['disapproved', 'cancelled'])->count(),
        ];
    }

    // ── Approve in full — single step, deducts inventory ──
    public function approve(ItemRequest $req)
    {
        if ($req->status !== 'pending') {
            return back()->with('error', 'This request has already been handled.');
        }

        $item = $req->inventoryItem;
        if (!$item || $item->quantity < $req->quantity_requested) {
            return back()->with('error', 'Insufficient stock to approve this request in full — use Partial instead.');
        }

        DB::transaction(function () use ($req, $item) {
            $item->decrement('quantity', $req->quantity_requested);

            $req->update([
                'quantity_approved' => $req->quantity_requested,
                'status'            => 'approved',
                'handled_by'        => Auth::id(),
                'handled_at'        => now(),
            ]);

            Transaction::create([
                'inventory_item_id' => $item->id,
                'department_id'     => $req->department_id,
                'processed_by'      => Auth::id(),
                'quantity'          => $req->quantity_requested,
                'recipient'         => $req->requester->name ?? 'Department',
                'remarks'           => 'Department request approved: ' . $req->item_description,
                'type'              => 'stock_out',
            ]);
        });

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_approved',
            title:   'Request Approved',
            message: 'Your request for "' . $req->item_description . '" has been approved and is ready.',
            link:    '/ccis/procurement/purchase-requests'
        );

        return back()->with('success', 'Request approved and inventory updated.');
    }

    // ── Mark an approved/fulfilled request as delivered ──
    // Notifies CCIS, who then confirms actual physical receipt themselves
    // (RequestController::confirmReceived on the CCIS side).
    public function markDelivered(ItemRequest $req)
    {
        if (!in_array($req->status, ['approved', 'partial_agreed'], true)) {
            return back()->with('error', 'Only approved or agreed-to requests can be marked delivered.');
        }
        if ($req->delivered_at) {
            return back()->with('error', 'This item has already been marked delivered.');
        }

        // A full approval already deducted stock in approve(). An agreed
        // partial offer never did — deduct the agreed quantity now, as it
        // physically leaves the Supply Office.
        if ($req->status === 'partial_agreed') {
            $item = $req->inventoryItem;
            if (!$item || $item->quantity < $req->quantity_approved) {
                return back()->with('error', 'Insufficient stock to deliver the agreed ' . $req->quantity_approved . ' ' . $req->unit
                    . '. Available: ' . ($item->quantity ?? 0) . '.');
            }

            DB::transaction(function () use ($req, $item) {
                $item->decrement('quantity', $req->quantity_approved);

                Transaction::create([
                    'inventory_item_id' => $item->id,
                    'department_id'     => $req->department_id,
                    'processed_by'      => Auth::id(),
                    'quantity'          => $req->quantity_approved,
                    'recipient'         => $req->requester->name ?? 'Department',
                    'remarks'           => 'Partial request delivered: ' . $req->item_description,
                    'type'              => 'stock_out',
                ]);
            });
        }

        $req->update([
            'delivered_at' => now(),
            'delivered_by' => Auth::id(),
        ]);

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

    // ── Offer a smaller quantity than requested ───────
    public function partial(Request $request, ItemRequest $req)
    {
        $data = $request->validate([
            'quantity_available' => 'required|integer|min:1|max:' . $req->quantity_requested,
            'message'            => 'nullable|string|max:500',
        ]);

        if ($req->status !== 'pending') {
            return back()->with('error', 'This request has already been handled.');
        }

        $req->update([
            'quantity_approved' => $data['quantity_available'],
            'status'            => 'partial_offered',
            'handled_by'        => Auth::id(),
            'handled_at'        => now(),
        ]);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => $data['message'] ?? (
                'We can provide ' . $data['quantity_available'] . ' ' . $req->unit
                . ' instead of the requested ' . $req->quantity_requested . '.'
            ),
            'sender_role'     => 'admin',
        ]);

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_submitted',
            title:   'Partial Offer Made',
            message: 'The Supply Office can provide ' . $data['quantity_available'] . ' '
                     . $req->unit . ' of "' . $req->item_description . '".',
            link:    '/ccis/procurement/purchase-requests'
        );

        return back()->with('success', 'Partial offer sent to CCIS.');
    }

    // ── No stock available ─────────────────────────────
    public function disapprove(Request $request, ItemRequest $req)
    {
        $data = $request->validate(['message' => 'nullable|string|max:500']);

        if ($req->status !== 'pending') {
            return back()->with('error', 'This request has already been handled.');
        }

        $req->update([
            'status'     => 'disapproved',
            'handled_by' => Auth::id(),
            'handled_at' => now(),
        ]);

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
            title:   'No Stock — Raise a Purchase Order',
            message: 'No stock available for "' . $req->item_description . '" (' . $req->pr_no . '). '
                     . 'You can raise a Purchase Order for it from Procurement.',
            link:    '/ccis/procurement/purchase-requests'
        );

        return back()->with('success', 'Request disapproved.');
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
            message: 'You have a new message about "' . $req->item_description . '".',
            link:    '/ccis/procurement/purchase-requests'
        );

        return response()->json(['success' => true]);
    }

    // ── Get messages — admin sees the full ccis <-> admin
    // conversation (no internal-only layer anymore)
    public function getMessages(ItemRequest $req)
    {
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