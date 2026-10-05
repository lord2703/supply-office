<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Department;
use App\Models\DepartmentInventory;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\RequestMessage;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    private function ownsRequest(ItemRequest $req): bool
    {
        return (int) $req->requester_id === (int) Auth::id();
    }

    // The list lives in the Procurement page's "Purchase Request" tab now
    // (Ccis\ProcurementController); this URL is kept so old links land there.
    public function index()
    {
        return redirect()->route('ccis.procurement.index', 'purchase-requests');
    }

    // Data for the Procurement page's Purchase Request tab.
    public function listingData(): array
    {
        $requests = ItemRequest::where('requester_id', Auth::id())
            ->with(['inventoryItem', 'department', 'activity', 'messages', 'purchaseOrders.iar.requisitions'])
            ->latest()->paginate(Setting::perPage());

        $items = InventoryItem::orderBy('name')->get(['id', 'name', 'category', 'unit', 'quantity', 'unit_price']);

        $activities = Activity::where('department_id', Department::ccisId())
            ->with(['reviewer', 'itemRequests'])
            ->withCount('itemRequests')
            ->latest()->get();

        $total       = ItemRequest::where('requester_id', Auth::id())->count();
        $pending     = ItemRequest::where('requester_id', Auth::id())->awaitingDecision()->count();
        $approved    = ItemRequest::where('requester_id', Auth::id())->where('status', 'approved')->count();
        $disapproved = ItemRequest::where('requester_id', Auth::id())
                           ->whereIn('status', ['disapproved', 'cancelled'])->count();

        return compact(
            'requests', 'items', 'activities',
            'total', 'pending', 'approved', 'disapproved'
        );
    }

    // ── Live JSON for polling ─────────────────────────
    public function liveData()
    {
        $requests = ItemRequest::where('requester_id', Auth::id())->latest()->get();

        return response()->json([
            'requests' => $requests->map(fn($r) => [
                'id'                => $r->id,
                'status'            => $r->status,
                'status_label'      => $this->ccisStatusLabel($r->status),
                'status_class'      => $this->ccisStatusClass($r->status),
                'quantity_approved' => $r->quantity_approved,
            ]),
            'total'       => $requests->count(),
            'pending'     => $requests->whereNotIn('status', ItemRequest::DECIDED_STATUSES)->count(),
            'approved'    => $requests->where('status', 'approved')->count(),
            'disapproved' => $requests->whereIn('status', ['disapproved', 'cancelled'])->count(),
        ]);
    }

    // ── Propose a new Activity Design ──
    // Per the client: the department already has its own PPMP document
    // format, so an Activity Design here is just Name + Date + that document
    // as an optional PDF (it can also be attached later — attachPdf()).
    public function storeActivity(Request $request)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'activity_date' => 'nullable|date',
            'attachment'    => 'nullable|file|mimes:pdf|max:10240', // 10MB
        ], [
            'attachment.mimes' => 'The attachment must be a PDF file.',
            'attachment.max'   => 'The PDF must be under 10MB.',
        ]);

        $path         = null;
        $originalName = null;
        if ($request->hasFile('attachment')) {
            $path         = $request->file('attachment')->store('activity-attachments', 'public');
            $originalName = $request->file('attachment')->getClientOriginalName();
        }

        $activity = Activity::create([
            'department_id'            => Department::ccisId(),
            'created_by'               => Auth::id(),
            'name'                     => $data['name'],
            'activity_date'            => $data['activity_date'] ?? null,
            'attachment_path'          => $path,
            'attachment_original_name' => $originalName,
            'status'                   => 'pending',
        ]);

        Notification::notifyAdmins(
            'pr_submitted',
            'New Activity Design Proposal',
            Auth::user()->name . ' proposed the activity design "' . $activity->name . '" for review.',
            '/admin/procurement/activity-designs'
        );

        return back()->with('success', 'Activity design "' . $activity->name . '" submitted for Supply Office review.');
    }

    // ── Submit a Purchase Request (one or more items at once) ─
    // Items can be requested standalone or against an existing Activity
    // Design of this department (Activity Designs are created by storeActivity()).
    public function store(Request $request)
    {
        $departmentId = Department::ccisId();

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

            'activity_id' => [
                'nullable',
                Rule::exists('activities', 'id')->where('department_id', $departmentId),
            ],
        ]);

        $activityId = $data['activity_id'] ?? null;

        // ── Enforce the PPMP rule: items attached to an Activity Design are
        // limited to Food / Tokens / Tarpaulins / Venue-Accommodation.
        if ($activityId) {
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
                    'items' => 'Activity Design items can only be Food, Tokens, '
                             . 'Tarpaulins, or Venue/Accommodation. Please fix or remove: '
                             . implode(', ', $invalidLabels),
                ])->withInput();
            }
        }

        $itemNames = [];

        DB::transaction(function () use ($data, $departmentId, $activityId, &$itemNames) {
            foreach ($data['items'] as $line) {
                if (!empty($line['inventory_item_id'])) {
                    $item            = InventoryItem::findOrFail($line['inventory_item_id']);
                    $itemDescription = $item->name;
                    $itemCategory    = $item->category;
                    $itemUnit        = $item->unit;
                    $isCustom        = false;
                    $inventoryItemId = $item->id;
                    // Snapshot the catalog's current price at request time.
                    $unitCost        = $item->unit_price;
                } else {
                    $itemDescription = $line['custom_item_name'];
                    $itemCategory    = $line['custom_item_category'] ?? 'Uncategorized';
                    $itemUnit        = $line['custom_item_unit'];
                    $isCustom        = true;
                    $inventoryItemId = null;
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
        });

        $summary = count($itemNames) === 1
            ? '"' . $itemNames[0] . '"'
            : count($itemNames) . ' items (' . implode(', ', array_slice($itemNames, 0, 3))
              . (count($itemNames) > 3 ? ', ...' : '') . ')';

        Notification::notifyAdmins(
            'pr_submitted',
            'New Purchase Request',
            Auth::user()->name . ' requested ' . $summary . '.',
            '/admin/procurement/purchase-requests'
        );

        $count = count($itemNames);
        return back()->with('success', $count > 1
            ? "Purchase request submitted with {$count} items. The Supply Office will review it shortly."
            : 'Purchase request submitted. The Supply Office will review it shortly.');
    }

    // ── Attach the Activity Design PDF later, once it's ready ──
    // Replaces or adds the attachment on an existing Activity Design.
    public function attachPdf(Request $request, Activity $activity)
    {
        abort_if((int) $activity->department_id !== Department::ccisId(), 403);

        $request->validate([
            'attachment' => 'required|file|mimes:pdf|max:10240',
        ], [
            'attachment.required' => 'Please choose a PDF file to attach.',
            'attachment.mimes'    => 'The attachment must be a PDF file.',
            'attachment.max'      => 'The PDF must be under 10MB.',
        ]);

        $oldPath = $activity->attachment_path;
        $path    = $request->file('attachment')->store('activity-attachments', 'public');

        $activity->update([
            'attachment_path'          => $path,
            'attachment_original_name' => $request->file('attachment')->getClientOriginalName(),
        ]);

        // Remove the replaced file only once the new one is saved.
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('success', 'PDF attached to "' . $activity->name . '".');
    }

    // ── Legacy stock flow: CCIS confirms receipt of an item the Supply
    // Office marked as delivered (new PRs end with the RIS receipt instead). ──
    public function confirmReceived(ItemRequest $req)
    {
        if (!$this->ownsRequest($req)) {
            return back()->with('error', 'Invalid action.');
        }

        $confirmed = DB::transaction(function () use ($req) {
            // Lock and re-check so a double submit can't credit the stock twice.
            $fresh = ItemRequest::lockForUpdate()->find($req->id);
            if (!$fresh || !$fresh->isAwaitingConfirmation()) {
                return false;
            }

            $fresh->update(['confirmed_received_at' => now()]);

            // Custom (non-catalog) items have no inventory record to credit.
            if ($fresh->inventory_item_id && $fresh->quantity_approved > 0) {
                DepartmentInventory::addStock(
                    (int) ($fresh->department_id ?? Department::ccisId()),
                    (int) $fresh->inventory_item_id,
                    (int) $fresh->quantity_approved
                );
            }

            return true;
        });

        if (!$confirmed) {
            return back()->with('error', 'This request is not waiting for your confirmation.');
        }

        Notification::notifyAdmins(
            'pr_approved',
            'Delivery Confirmed by CCIS',
            Auth::user()->name . ' confirmed receipt of "' . $req->item_description . '".',
            '/admin/procurement/purchase-requests'
        );

        return back()->with('success', 'Receipt confirmed for "' . $req->item_description . '".');
    }

    // ── Legacy stock flow: CCIS agrees to a partial offer ──
    public function agree(ItemRequest $req)
    {
        if (!$this->ownsRequest($req) || $req->status !== 'partial_offered') {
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

        Notification::notifyAdmins(
            'pr_approved',
            'CCIS Agreed to Partial Offer',
            Auth::user()->name . ' agreed to receive ' . $req->quantity_approved . ' ' . $req->unit
                . ' of "' . $req->item_description . '".',
            '/admin/procurement/purchase-requests'
        );

        return back()->with('success', 'You agreed to the partial offer. The Supply Office will process your request.');
    }

    // ── Legacy stock flow: CCIS declines a partial offer ──
    public function disagree(Request $request, ItemRequest $req)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        if (!$this->ownsRequest($req) || $req->status !== 'partial_offered') {
            return back()->with('error', 'Invalid action.');
        }

        $req->update(['status' => 'cancelled']);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => 'I cannot accept the partial offer. Reason: ' . $request->reason,
            'sender_role'     => 'ccis',
        ]);

        Notification::notifyAdmins(
            'pr_rejected',
            'CCIS Declined Partial Offer',
            Auth::user()->name . ' declined the partial offer for "' . $req->item_description . '".',
            '/admin/procurement/purchase-requests'
        );

        return back()->with('success', 'You have declined the offer. Request cancelled.');
    }

    // ── CCIS sends a message ──────────────────────────
    public function message(Request $request, ItemRequest $req)
    {
        if (!$this->ownsRequest($req)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate(['message' => 'required|string|max:1000']);

        RequestMessage::create([
            'item_request_id' => $req->id,
            'sender_id'       => Auth::id(),
            'message'         => $request->message,
            'sender_role'     => 'ccis',
        ]);

        Notification::notifyAdmins(
            'pr_submitted',
            'New Message from CCIS',
            Auth::user()->name . ' sent a message about "' . $req->item_description . '" (' . $req->pr_no . ').',
            '/admin/procurement/purchase-requests'
        );

        return response()->json(['success' => true]);
    }

    // ── Get messages — CCIS ↔ Supply Office thread ────
    public function getMessages(ItemRequest $req)
    {
        if (!$this->ownsRequest($req)) {
            return response()->json([], 403);
        }

        // Opening the thread = seen: mark the Supply Office's messages read
        // (clears the Chat badge) and the matching bell notifications too.
        $req->messages()->where('sender_role', 'admin')->where('is_read', false)->update(['is_read' => true]);
        Notification::markChatRead(Auth::id(), $req);

        $messages = $req->messages()->with('sender')->get();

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
