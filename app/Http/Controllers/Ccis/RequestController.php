<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\RequestMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequestController extends Controller
{
    // ── Status label map (internal → CCIS-friendly) ───
    // CCIS must never see admin-internal statuses
    private function ccisStatusLabel(string $status): string
    {
        return match($status) {
            'pending'           => 'Pending',
            'reviewing'         => 'In Review',
            'sent_to_admin'     => 'Pending',       // hide internal step
            'admin_approved'    => 'Pending',       // hide internal step
            'admin_partial'     => 'Pending',       // hide internal step
            'admin_disapproved' => 'Pending',       // hide internal step
            'partial_offered'   => 'Partial Offered',
            'partial_agreed'    => 'Partial Agreed',
            'approved'          => 'Approved',
            'disapproved'       => 'Disapproved',
            'cancelled'         => 'Cancelled',
            default             => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    // ── CSS class map for status badge ────────────────
    private function ccisStatusClass(string $status): string
    {
        return match($status) {
            'approved'                                      => 'approved',
            'partial_offered', 'partial_agreed'            => 'partial',
            'disapproved', 'cancelled'                     => 'disapproved',
            default                                        => 'pending',
        };
    }

    public function index()
    {
        $requests = ItemRequest::where('requester_id', Auth::id())
            ->with(['inventoryItem', 'department', 'messages'])
            ->latest()->paginate(15);

        $items = InventoryItem::orderBy('name')->get(['id', 'name', 'category', 'unit']);

        $total       = ItemRequest::where('requester_id', Auth::id())->count();
        $pending     = ItemRequest::where('requester_id', Auth::id())
                           ->whereNotIn('status', ['approved', 'disapproved', 'cancelled'])->count();
        $approved    = ItemRequest::where('requester_id', Auth::id())->where('status', 'approved')->count();
        $disapproved = ItemRequest::where('requester_id', Auth::id())
                           ->whereIn('status', ['disapproved', 'cancelled'])->count();

        return view('ccis.requests', compact(
            'requests', 'items',
            'total', 'pending', 'approved', 'disapproved'
        ));
    }

    // ── Live JSON for polling ─────────────────────────
    public function liveData()
    {
        $uid      = Auth::id();
        $requests = ItemRequest::where('requester_id', $uid)->latest()->get();

        return response()->json([
            'requests' => $requests->map(fn($r) => [
                'id'                => $r->id,
                'status'            => $r->status,
                // Use friendly label — never expose internal admin statuses
                'status_label'      => $this->ccisStatusLabel($r->status),
                'status_class'      => $this->ccisStatusClass($r->status),
                'quantity_approved' => $r->quantity_approved,
            ]),
            'total'       => $requests->count(),
            'pending'     => $requests->whereNotIn('status', ['approved', 'disapproved', 'cancelled'])->count(),
            'approved'    => $requests->where('status', 'approved')->count(),
            'disapproved' => $requests->whereIn('status', ['disapproved', 'cancelled'])->count(),
        ]);
    }

    // ── Submit new request ────────────────────────────
    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id'  => 'required|exists:inventory_items,id',
            'quantity_requested' => 'required|integer|min:1',
            'purpose'            => 'required|string|max:500',
            'needed_date'        => 'nullable|date|after:today',
            'remarks'            => 'nullable|string|max:500',
        ]);

        $item = InventoryItem::findOrFail($data['inventory_item_id']);

        // Auto-set department from the user's department_id
        $departmentId = Auth::user()->department_id
            ?? Department::where('name', 'CCIS')->value('id');

        ItemRequest::create([
            ...$data,
            'department_id'    => $departmentId,
            'requester_id'     => Auth::id(),
            'item_description' => $item->name,
            'category'         => $item->category,
            'unit'             => $item->unit,
            'status'           => 'pending',
        ]);

        User::where('role', 'ppmp')->where('status', 'active')->get()
            ->each(fn($u) => Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_submitted',
                title:   'New Department Request',
                message: Auth::user()->name . ' requested "' . $item->name . '" — '
                         . $data['quantity_requested'] . ' ' . $item->unit . '.',
                link:    '/admin/dept-requests'
            ));

        return back()->with('success', 'Request submitted. PPMP will review it shortly.');
    }

    // ── CCIS agrees to partial offer ──────────────────
    public function agree(ItemRequest $req)
    {
        if ($req->requester_id !== Auth::id() || $req->status !== 'partial_offered') {
            return back()->with('error', 'Invalid action.');
        }

        $req->update(['status' => 'partial_agreed']);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'I agree with the partial quantity of '
                                 . $req->quantity_approved . ' ' . $req->unit . '. Please proceed.',
            'sender_role'     => 'ccis',
        ]);

        User::where('role', 'ppmp')->get()->each(fn($u) =>
            Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_approved',
                title:   'CCIS Agreed to Partial Offer',
                message: Auth::user()->name . ' agreed to receive '
                         . $req->quantity_approved . ' ' . $req->unit
                         . ' of "' . $req->item_description . '".',
                link:    '/admin/dept-requests'
            )
        );

        return back()->with('success', 'You agreed to the partial offer. PPMP will process your request.');
    }

    // ── CCIS disagrees ────────────────────────────────
    public function disagree(Request $request, ItemRequest $req)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        if ($req->requester_id !== Auth::id() || $req->status !== 'partial_offered') {
            return back()->with('error', 'Invalid action.');
        }

        $req->update(['status' => 'cancelled']);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'I cannot accept the partial offer. Reason: ' . $request->reason,
            'sender_role'     => 'ccis',
        ]);

        User::where('role', 'ppmp')->get()->each(fn($u) =>
            Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_rejected',
                title:   'CCIS Declined Partial Offer',
                message: Auth::user()->name . ' declined the partial offer for "'
                         . $req->item_description . '".',
                link:    '/admin/dept-requests'
            )
        );

        return back()->with('success', 'You have declined the offer. Request cancelled.');
    }

    // ── CCIS sends a message ──────────────────────────
    public function message(Request $request, ItemRequest $req)
    {
        if ($req->requester_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate(['message' => 'required|string|max:1000']);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => $request->message,
            'sender_role'     => 'ccis',
        ]);

        User::where('role', 'ppmp')->get()->each(fn($u) =>
            Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_submitted',
                title:   'New Message from CCIS',
                message: Auth::user()->name . ' sent a message about "' . $req->item_description . '".',
                link:    '/admin/dept-requests'
            )
        );

        return response()->json(['success' => true]);
    }

    // ── Get messages — CCIS only sees ccis + ppmp messages
    // Admin ↔ PPMP internal messages are hidden from CCIS
    public function getMessages(ItemRequest $req)
    {
        if ($req->requester_id !== Auth::id()) {
            return response()->json([], 403);
        }

        // Filter: only show messages relevant to CCIS (ccis ↔ ppmp conversation)
        // Admin messages are internal and must NOT be visible to CCIS
        $messages = $req->messages
            ->whereIn('sender_role', ['ccis', 'ppmp'])
            ->values();

        return response()->json(
            $messages->map(fn($m) => [
                'id'          => $m->id,
                'message'     => $m->message,
                'sender_role' => $m->sender_role,
                'sender_name' => $m->sender_role === 'ppmp' ? 'PPMP Office' : ($m->sender->name ?? 'You'),
                'time'        => $m->created_at->diffForHumans(),
            ])
        );
    }
}