<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\RequestMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RequestController extends Controller
{
    // ── Status label map (internal → CCIS-friendly) ───
    private function ccisStatusLabel(string $status): string
    {
        return match($status) {
            'pending'           => 'Pending',
            'reviewing'         => 'In Review',
            'sent_to_admin'     => 'Pending',
            'admin_approved'    => 'Pending',
            'admin_partial'     => 'Pending',
            'admin_disapproved' => 'Pending',
            'partial_offered'   => 'Partial Offered',
            'partial_agreed'    => 'Partial Agreed',
            'approved'          => 'Approved',
            'disapproved'       => 'Disapproved',
            'cancelled'         => 'Cancelled',
            default             => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function ccisStatusClass(string $status): string
    {
        return match($status) {
            'approved'                          => 'approved',
            'partial_offered', 'partial_agreed' => 'partial',
            'disapproved', 'cancelled'          => 'disapproved',
            default                             => 'pending',
        };
    }

    private function departmentId(): ?int
    {
        return Auth::user()->department_id
            ?? Department::where('name', 'CCIS')->value('id');
    }

    public function index()
    {
        $requests = ItemRequest::where('requester_id', Auth::id())
            ->with(['inventoryItem', 'department', 'activity', 'messages'])
            ->latest()->paginate(15);

        $items = InventoryItem::orderBy('name')->get(['id', 'name', 'category', 'unit']);

        $activities = Activity::where('department_id', $this->departmentId())
            ->with('reviewer')
            ->withCount('itemRequests')
            ->latest()->get();

        $total       = ItemRequest::where('requester_id', Auth::id())->count();
        $pending     = ItemRequest::where('requester_id', Auth::id())
                           ->whereNotIn('status', ['approved', 'disapproved', 'cancelled'])->count();
        $approved    = ItemRequest::where('requester_id', Auth::id())->where('status', 'approved')->count();
        $disapproved = ItemRequest::where('requester_id', Auth::id())
                           ->whereIn('status', ['disapproved', 'cancelled'])->count();

        return view('ccis.requests', compact(
            'requests', 'items', 'activities',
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

    // ── Propose a new Activity Design (approval workflow) ──
    public function storeActivity(Request $request)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'activity_type' => 'nullable|string|max:255',
            'activity_date' => 'nullable|date',
            'description'   => 'required|string|max:1000',
        ], [
            'description.required' => 'Please describe what this activity is for — the Supply Office reviews this.',
        ]);

        $activity = Activity::create([
            'department_id' => $this->departmentId(),
            'created_by'    => Auth::id(),
            'name'          => $data['name'],
            'activity_type' => $data['activity_type'] ?? null,
            'activity_date' => $data['activity_date'] ?? null,
            'description'   => $data['description'],
            'status'        => 'pending',
        ]);

        User::where('role', 'admin')->where('status', 'active')->get()
            ->each(fn($u) => Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_submitted',
                title:   'New Activity Design Proposal',
                message: Auth::user()->name . ' proposed the activity design "' . $activity->name . '" for review.',
                link:    '/admin/activity-designs'
            ));

        return back()->with('success', 'Activity design "' . $activity->name . '" submitted for Supply Office review.');
    }

    // ── Submit new request (one or more items at once) ─
    public function store(Request $request)
    {
        $departmentId = $this->departmentId();

        $data = $request->validate([
            'items'                          => 'required|array|min:1',
            'items.*.inventory_item_id'      => 'nullable|exists:inventory_items,id|required_without:items.*.custom_item_name',
            'items.*.custom_item_name'       => 'nullable|string|max:255|required_without:items.*.inventory_item_id',
            'items.*.custom_item_unit'       => 'nullable|string|max:50|required_with:items.*.custom_item_name',
            'items.*.custom_item_category'   => 'nullable|string|max:100',
            'items.*.quantity_requested'     => 'required|integer|min:1',

            'purpose'            => 'required|string|max:500',
            'needed_date'        => 'nullable|date|after:today',
            'remarks'            => 'nullable|string|max:500',

            // SECURITY: activity must belong to THIS department.
            'activity_id'        => [
                'nullable',
                Rule::exists('activities', 'id')->where('department_id', $departmentId),
            ],
            'new_activity_name'  => 'nullable|string|max:255',
            'new_activity_type'  => 'nullable|string|max:255',
            'new_activity_date'  => 'nullable|date',
            'new_activity_description' => 'nullable|string|max:1000|required_with:new_activity_name',
        ], [
            'new_activity_description.required_with' => 'Please describe what this activity is for — the Supply Office reviews this.',
        ]);

        // Inline-created activities enter the same proposal workflow (pending)
        // — this IS the "propose an activity" step, folded into one submission
        // together with the items, rather than a separate flow.
        $activityId = $data['activity_id'] ?? null;
        $isActivityRequest = !empty($activityId) || !empty($data['new_activity_name']);

        // ── Enforce the PPMP rule: items attached to an Activity Design are
        // limited to Food / Tokens / Tarpaulins / Venue-Accommodation. Checked
        // BEFORE anything is created so a bad line never leaves a half-built
        // activity or a partial set of item requests behind.
        if ($isActivityRequest) {
            $allowed = array_map('strtolower', Activity::ALLOWED_ITEM_CATEGORIES);
            $invalidLabels = [];

            foreach ($data['items'] as $line) {
                if (!empty($line['inventory_item_id'])) {
                    $catalogItem = InventoryItem::find($line['inventory_item_id']);
                    $category    = $catalogItem->category ?? '';
                    $label       = $catalogItem->name ?? 'item';
                } else {
                    $category = $line['custom_item_category'] ?? '';
                    $label    = $line['custom_item_name'] ?? 'item';
                }

                if (!in_array(strtolower(trim($category)), $allowed, true)) {
                    $invalidLabels[] = $label;
                }
            }

            if ($invalidLabels) {
                return back()->withErrors([
                    'items' => 'Activity Design requests can only include Food, Tokens, '
                             . 'Tarpaulins, or Venue/Accommodation items. Please fix or remove: '
                             . implode(', ', $invalidLabels),
                ])->withInput();
            }
        }

        if (empty($activityId) && !empty($data['new_activity_name'])) {
            $activity = Activity::create([
                'department_id' => $departmentId,
                'created_by'    => Auth::id(),
                'name'          => $data['new_activity_name'],
                'activity_type' => $data['new_activity_type'] ?? null,
                'activity_date' => $data['new_activity_date'] ?? null,
                'description'   => $data['new_activity_description'] ?? null,
                'status'        => 'pending',
            ]);
            $activityId = $activity->id;

            User::where('role', 'admin')->where('status', 'active')->get()
                ->each(fn($u) => Notification::notifyUser(
                    userId:  $u->id,
                    type:    'pr_submitted',
                    title:   'New Activity Design Proposal',
                    message: Auth::user()->name . ' proposed the activity design "' . $activity->name . '" for review.',
                    link:    '/admin/activity-designs'
                ));
        }

        $itemNames = [];

        foreach ($data['items'] as $line) {
            if (!empty($line['inventory_item_id'])) {
                $item            = InventoryItem::findOrFail($line['inventory_item_id']);
                $itemDescription = $item->name;
                $itemCategory    = $item->category;
                $itemUnit        = $item->unit;
                $isCustom        = false;
                $inventoryItemId = $item->id;
                // Snapshot the catalog's current price — the PPMP's per-item
                // Unit Cost. The Supply Office can still adjust this later
                // via the Activity Design's PPMP Details.
                $unitCost        = $item->unit_price;
            } else {
                $itemDescription = $line['custom_item_name'];
                $itemCategory    = $line['custom_item_category'] ?? 'Uncategorized';
                $itemUnit        = $line['custom_item_unit'];
                $isCustom        = true;
                $inventoryItemId = null;
                // No catalog price to snapshot — Supply Office fills this in
                // during PPMP review.
                $unitCost        = null;
            }

            ItemRequest::create([
                'department_id'      => $departmentId,
                'activity_id'        => $activityId,
                'requester_id'       => Auth::id(),
                'inventory_item_id'  => $inventoryItemId,
                'is_custom_item'     => $isCustom,
                'item_description'   => $itemDescription,
                'category'           => $itemCategory,
                'unit'               => $itemUnit,
                'quantity_requested' => $line['quantity_requested'],
                'unit_cost'          => $unitCost,
                'purpose'            => $data['purpose'],
                'needed_date'        => $data['needed_date'] ?? null,
                'remarks'            => $data['remarks'] ?? null,
                'status'             => 'pending',
            ]);

            $itemNames[] = $itemDescription;
        }

        $summary = count($itemNames) === 1
            ? '"' . $itemNames[0] . '"'
            : count($itemNames) . ' items (' . implode(', ', array_slice($itemNames, 0, 3))
              . (count($itemNames) > 3 ? ', ...' : '') . ')';

        User::where('role', 'admin')->where('status', 'active')->get()
            ->each(fn($u) => Notification::notifyUser(
                userId:  $u->id,
                type:    'pr_submitted',
                title:   'New Department Request',
                message: Auth::user()->name . ' requested ' . $summary . '.',
                link:    '/admin/dept-requests'
            ));

        $count = count($itemNames);
        return back()->with('success', $count > 1
            ? "Request submitted with {$count} items. The Supply Office will review it shortly."
            : 'Request submitted. The Supply Office will review it shortly.');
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

        User::where('role', 'admin')->get()->each(fn($u) =>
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

        return back()->with('success', 'You agreed to the partial offer. The Supply Office will process your request.');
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

        User::where('role', 'admin')->get()->each(fn($u) =>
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

        User::where('role', 'admin')->get()->each(fn($u) =>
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

    // ── Get messages — CCIS ↔ Supply Office thread ────
    public function getMessages(ItemRequest $req)
    {
        if ($req->requester_id !== Auth::id()) {
            return response()->json([], 403);
        }

        $messages = $req->messages
            ->whereIn('sender_role', ['ccis', 'admin'])
            ->values();

        return response()->json(
            $messages->map(fn($m) => [
                'id'          => $m->id,
                'message'     => $m->message,
                'sender_role' => $m->sender_role,
                'sender_name' => $m->sender_role === 'admin' ? 'Supply Office' : ($m->sender->name ?? 'You'),
                'time'        => $m->created_at->diffForHumans(),
            ])
        );
    }
}