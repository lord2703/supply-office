<?php

namespace App\Http\Controllers\Ppmp;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\RequestMessage;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DeptRequestController extends Controller
{
    private function resolveDepartmentId(ItemRequest $req): ?int
    {
        if ($req->department_id) return $req->department_id;
        $user = $req->requester;
        if ($user && $user->department_id) return $user->department_id;
        return \App\Models\Department::value('id');
    }

    // ── PPMP: List all dept requests ──────────────────
    public function index()
    {
        $requests = ItemRequest::with(['requester', 'inventoryItem', 'department', 'messages'])
            ->latest()->paginate(20);

        $total    = ItemRequest::count();
        $pending  = ItemRequest::whereIn('status', ['pending', 'reviewing', 'partial_agreed', 'sent_to_admin'])->count();
        $approved = ItemRequest::where('status', 'approved')->count();
        $offered  = ItemRequest::where('status', 'partial_offered')->count();
        $closed   = ItemRequest::whereIn('status', ['disapproved', 'cancelled'])->count();

        return view('ppmp.dept-requests', compact(
            'requests', 'total', 'pending', 'approved', 'offered', 'closed'
        ));
    }

    // ── Admin: List only requests sent to admin ───────
    public function adminIndex()
    {
        $requests = ItemRequest::with(['requester', 'inventoryItem', 'department', 'messages'])
            ->whereIn('status', ['sent_to_admin', 'admin_approved', 'admin_partial', 'admin_disapproved'])
            ->latest()->paginate(20);

        $pending    = ItemRequest::where('status', 'sent_to_admin')->count();
        $responded  = ItemRequest::whereIn('status', ['admin_approved', 'admin_partial', 'admin_disapproved'])->count();
        $total      = $pending + $responded;

        return view('admin.supply-requests', compact(  // → resources/views/admin/supply-requests.blade.php
            'requests', 'total', 'pending', 'responded'
        ));
    }

    // ── Live JSON for PPMP polling ────────────────────
    public function liveData()
    {
        return response()->json([
            'total'    => ItemRequest::count(),
            'pending'  => ItemRequest::whereIn('status', ['pending', 'reviewing', 'partial_agreed', 'sent_to_admin'])->count(),
            'approved' => ItemRequest::where('status', 'approved')->count(),
            'offered'  => ItemRequest::where('status', 'partial_offered')->count(),
            'closed'   => ItemRequest::whereIn('status', ['disapproved', 'cancelled'])->count(),
        ]);
    }

    // ────────────────────────────────────────────────────
    // STEP 1 — PPMP forwards to Admin
    // ────────────────────────────────────────────────────
    public function sendToAdmin(Request $request, ItemRequest $req)
    {
        if (!in_array($req->status, ['pending', 'reviewing'])) {
            return back()->with('error', 'This request cannot be forwarded.');
        }

        $req->update([
            'status'     => 'sent_to_admin',
            'handled_by' => Auth::id(),
            'handled_at' => now(),
        ]);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'Request for "' . $req->item_description . '" ('
                                 . $req->quantity_requested . ' ' . $req->unit
                                 . ') has been forwarded to the Supply Office for stock verification.',
            'sender_role'     => 'ppmp',
        ]);

        Notification::notifyAdmins(
            type:    'pr_submitted',
            title:   'Stock Verification Needed',
            message: 'PPMP forwarded a request for "' . $req->item_description . '" ('
                     . $req->quantity_requested . ' ' . $req->unit . '). Please check available stock.',
            link:    '/admin/supply-requests'
        );

        return back()->with('success', 'Request forwarded to Supply Office.');
    }

    // ────────────────────────────────────────────────────
    // STEP 2A — Admin: Full stock available (NO inventory deduction yet)
    // ────────────────────────────────────────────────────
    public function adminApprove(ItemRequest $req)
    {
        if ($req->status !== 'sent_to_admin') {
            return back()->with('error', 'Request is not pending admin review.');
        }

        $item = $req->inventoryItem;

        if (!$item || $item->quantity < $req->quantity_requested) {
            return back()->with('error',
                'Insufficient stock. Available: ' . ($item->quantity ?? 0) . ' ' . $req->unit
                . '. Use Partial or No Stock instead.'
            );
        }

        $req->update([
            'status'            => 'admin_approved',
            'quantity_approved' => $req->quantity_requested,
            'admin_handled_by'  => Auth::id(),
            'admin_handled_at'  => now(),
        ]);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'Supply Office confirmed: ' . $req->quantity_requested . ' '
                                 . $req->unit . ' of "' . $req->item_description
                                 . '" are available. PPMP may now approve the CCIS request.',
            'sender_role'     => 'admin',
        ]);

        // Notify PPMP to proceed with approving CCIS
        User::where('role', 'ppmp')->where('status', 'active')->get()
            ->each(fn($u) => Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_approved',
                title:   'Supply Office: Stock Available ✓',
                message: 'Stock confirmed for "' . $req->item_description . '" ('
                         . $req->quantity_requested . ' ' . $req->unit
                         . '). Please approve the CCIS request.',
                link:    '/admin/dept-requests'
            ));

        return back()->with('success', 'Stock confirmed. PPMP has been notified to approve the CCIS request.');
    }

    // ────────────────────────────────────────────────────
    // STEP 2B — Admin: Partial stock only
    // ────────────────────────────────────────────────────
    public function adminPartial(Request $request, ItemRequest $req)
    {
        $request->validate([
            'quantity_available' => 'required|integer|min:1|max:' . $req->quantity_requested,
            'message'            => 'nullable|string|max:500',
        ]);

        if ($req->status !== 'sent_to_admin') {
            return back()->with('error', 'Request is not pending admin review.');
        }

        $req->update([
            'status'            => 'admin_partial',
            'quantity_approved' => $request->quantity_available,
            'admin_handled_by'  => Auth::id(),
            'admin_handled_at'  => now(),
        ]);

        $msg = 'Supply Office can only provide ' . $request->quantity_available . ' '
               . $req->unit . ' of "' . $req->item_description
               . '" (requested: ' . $req->quantity_requested . '). ';
        if ($request->message) $msg .= $request->message . ' ';
        $msg .= 'Please offer this partial quantity to CCIS.';

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => $msg,
            'sender_role'     => 'admin',
        ]);

        User::where('role', 'ppmp')->where('status', 'active')->get()
            ->each(fn($u) => Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_submitted',
                title:   'Supply Office: Partial Stock Only',
                message: 'Only ' . $request->quantity_available . ' ' . $req->unit
                         . ' available for "' . $req->item_description . '". Please offer partial to CCIS.',
                link:    '/admin/dept-requests'   // ← PPMP's page
            ));

        return back()->with('success', 'Partial availability sent to PPMP.');
    }

    // ────────────────────────────────────────────────────
    // STEP 2C — Admin: No stock available
    // ────────────────────────────────────────────────────
    public function adminDisapprove(Request $request, ItemRequest $req)
    {
        $request->validate(['message' => 'nullable|string|max:500']);

        if ($req->status !== 'sent_to_admin') {
            return back()->with('error', 'Request is not pending admin review.');
        }

        $req->update([
            'status'           => 'admin_disapproved',
            'admin_handled_by' => Auth::id(),
            'admin_handled_at' => now(),
        ]);

        $reason = $request->message ?: 'No stock available at this time.';

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'Supply Office: "' . $req->item_description
                                 . '" is currently unavailable. ' . $reason
                                 . ' Please disapprove the CCIS request.',
            'sender_role'     => 'admin',
        ]);

        User::where('role', 'ppmp')->where('status', 'active')->get()
            ->each(fn($u) => Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_rejected',
                title:   'Supply Office: No Stock Available',
                message: '"' . $req->item_description . '" is unavailable. Please disapprove the CCIS request.',
                link:    '/admin/dept-requests'   // ← PPMP's page
            ));

        return back()->with('success', 'Disapproval sent to PPMP.');
    }

    // ────────────────────────────────────────────────────
    // STEP 3A — PPMP approves CCIS + deducts inventory
    // ────────────────────────────────────────────────────
    public function approve(ItemRequest $req)
    {
        if ($req->status !== 'admin_approved') {
            return back()->with('error', 'Awaiting Supply Office confirmation before approving.');
        }

        DB::transaction(function () use ($req) {
            $req->update([
                'status'            => 'approved',
                'quantity_approved' => $req->quantity_requested,
                'handled_by'        => Auth::id(),
                'handled_at'        => now(),
            ]);

            // Deduct inventory NOW (PPMP approves = items released)
            $item = $req->inventoryItem;
            if ($item && $item->quantity >= $req->quantity_requested) {
                $item->decrement('quantity', $req->quantity_requested);
            }

            Transaction::create([
                'inventory_item_id' => $req->inventory_item_id,
                'department_id'     => $this->resolveDepartmentId($req),
                'quantity'          => $req->quantity_requested,
                'recipient'         => optional($req->requester)->name ?? 'CCIS',
                'remarks'           => 'Issued via PPMP approval — Request #' . $req->id,
                'ppmp_id'           => null,
                'processed_by'      => Auth::id(),
                'type'              => 'stock_out',
            ]);
        });

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'Your request for ' . $req->quantity_requested . ' ' . $req->unit
                                 . ' of "' . $req->item_description
                                 . '" has been fully approved. Please wait for the item to be delivered to your department.',
            'sender_role'     => 'ppmp',
        ]);

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_approved',
            title:   'Item Request Approved ✓',
            message: 'Your request for "' . $req->item_description . '" ('
                     . $req->quantity_requested . ' ' . $req->unit . ') has been fully approved!',
            link:    '/ccis/requests'
        );

        return back()->with('success', 'CCIS request approved and inventory deducted.');
    }

    // ────────────────────────────────────────────────────
    // STEP 3B — PPMP offers partial to CCIS
    // ────────────────────────────────────────────────────
    public function partial(Request $request, ItemRequest $req)
    {
        if ($req->status !== 'admin_partial') {
            return back()->with('error', 'Awaiting Supply Office partial confirmation first.');
        }

        $req->update([
            'status'       => 'partial_offered',
            'handled_by'   => Auth::id(),
            'handled_at'   => now(),
            'ppmp_message' => $request->message ?? '',
        ]);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'We can only provide ' . $req->quantity_approved . ' '
                                 . $req->unit . ' of "' . $req->item_description
                                 . '" (out of ' . $req->quantity_requested . ' requested). '
                                 . 'Please reply if you agree or disagree.',
            'sender_role'     => 'ppmp',
        ]);

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_submitted',
            title:   'Partial Offer for Your Request',
            message: 'PPMP can only provide ' . $req->quantity_approved . ' '
                     . $req->unit . ' of "' . $req->item_description . '". Please check and reply.',
            link:    '/ccis/requests'
        );

        return back()->with('success', 'Partial offer sent to CCIS.');
    }

    // ────────────────────────────────────────────────────
    // STEP 3C — PPMP disapproves CCIS
    // ────────────────────────────────────────────────────
    public function disapprove(Request $request, ItemRequest $req)
    {
        if ($req->status !== 'admin_disapproved') {
            return back()->with('error', 'Awaiting Supply Office disapproval confirmation first.');
        }

        $req->update([
            'status'       => 'disapproved',
            'handled_by'   => Auth::id(),
            'handled_at'   => now(),
            'ppmp_message' => $request->message ?? '',
        ]);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'We regret that your request for "' . $req->item_description
                                 . '" cannot be fulfilled. The Supply Office has confirmed no stock is available.',
            'sender_role'     => 'ppmp',
        ]);

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_rejected',
            title:   'Item Request Disapproved',
            message: 'Your request for "' . $req->item_description
                     . '" has been disapproved due to unavailable stock.',
            link:    '/ccis/requests'
        );

        return back()->with('success', 'CCIS request disapproved.');
    }

    // ────────────────────────────────────────────────────
    // STEP 4 — PPMP final approves after CCIS agrees to partial
    //          (inventory deducts here too)
    // ────────────────────────────────────────────────────
    public function finalApprove(ItemRequest $req)
    {
        if ($req->status !== 'partial_agreed') {
            return back()->with('error', 'Request is not in partial agreed state.');
        }

        DB::transaction(function () use ($req) {
            $req->update([
                'status'     => 'approved',
                'handled_by' => Auth::id(),
                'handled_at' => now(),
            ]);

            $item = $req->inventoryItem;
            if ($item && $item->quantity >= $req->quantity_approved) {
                $item->decrement('quantity', $req->quantity_approved);
            }

            Transaction::create([
                'inventory_item_id' => $req->inventory_item_id,
                'department_id'     => $this->resolveDepartmentId($req),
                'quantity'          => $req->quantity_approved,
                'recipient'         => optional($req->requester)->name ?? 'CCIS',
                'remarks'           => 'Issued via PPMP partial approval — Request #' . $req->id,
                'ppmp_id'           => null,
                'processed_by'      => Auth::id(),
                'type'              => 'stock_out',
            ]);
        });

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'Your partial request of ' . $req->quantity_approved . ' '
                                 . $req->unit . ' of "' . $req->item_description
                                 . '" has been approved. Please wait for the item to be delivered to your department.',
            'sender_role'     => 'ppmp',
        ]);

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_approved',
            title:   'Partial Request Approved ✓',
            message: 'Your partial request for "' . $req->item_description . '" ('
                     . $req->quantity_approved . ' ' . $req->unit . ') is now approved!',
            link:    '/ccis/requests'
        );

        return back()->with('success', 'Partial request approved and inventory deducted.');
    }

    // ── Message & thread ──────────────────────────────
    public function message(Request $request, ItemRequest $req)
    {
        $request->validate(['message' => 'required|string|max:1000']);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => $request->message,
            'sender_role'     => Auth::user()->isAdmin() ? 'admin' : 'ppmp',
        ]);

        Notification::notifyUser(
            userId:  $req->requester_id,
            type:    'pr_submitted',
            title:   'New Message on Your Request',
            message: (Auth::user()->isAdmin() ? 'Supply Office' : 'PPMP')
                     . ' sent a message regarding your request for "' . $req->item_description . '".',
            link:    '/ccis/requests'
        );

        return back()->with('success', 'Message sent.');
    }

    public function getMessages(ItemRequest $req)
    {
        return response()->json(
            $req->messages->map(fn($m) => [
                'id'          => $m->id,
                'message'     => $m->message,
                'sender_role' => $m->sender_role,
                'sender_name' => $m->sender->name ?? '—',
                'time'        => $m->created_at->diffForHumans(),
            ])
        );
    }
}