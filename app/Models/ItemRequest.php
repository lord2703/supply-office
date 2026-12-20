<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Purchase Request.
class ItemRequest extends Model
{
    public const DECIDED_STATUSES = ['approved', 'disapproved', 'cancelled'];

    protected $fillable = [
        'requester_id', 'inventory_item_id', 'department_id', 'activity_id', 'is_custom_item',
        'item_description', 'category', 'unit',
        'quantity_requested', 'quantity_approved', 'unit_cost',
        'purpose', 'needed_date', 'remarks', 'requester_name', 'requester_title',
        'status', 'handled_by', 'handled_at',
        'delivered_at', 'delivered_by', 'confirmed_received_at',
        'po_generated',
        'legacy_stock_flow',
    ];

    protected $casts = [
        'needed_date'            => 'date',
        'handled_at'             => 'datetime',
        'is_custom_item'         => 'boolean',
        'unit_cost'              => 'decimal:2',
        'delivered_at'           => 'datetime',
        'confirmed_received_at'  => 'datetime',
        'po_generated'           => 'boolean',
        'legacy_stock_flow'      => 'boolean',
    ];

    // Gets the CCIS user who made it.
    public function requester()     { return $this->belongsTo(User::class, 'requester_id'); }
    // Gets the admin who handled it.
    public function handler()       { return $this->belongsTo(User::class, 'handled_by'); }
    // Gets the admin who delivered it.
    public function deliverer()     { return $this->belongsTo(User::class, 'delivered_by'); }
    // Gets the inventory item.
    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
    // Gets the department.
    public function department()    { return $this->belongsTo(Department::class); }
    // Gets its Activity Design.
    public function activity()      { return $this->belongsTo(Activity::class); }
    // Gets its chat messages.
    public function messages()      { return $this->hasMany(RequestMessage::class)->orderBy('created_at'); }
    // Gets its POs.
    public function purchaseOrders(){ return $this->hasMany(PurchaseOrder::class); }
    // Gets its requisitions.
    public function requisitions()  { return $this->hasMany(Ris::class); }

    // Filters the requests waiting for a decision.
    public function scopeAwaitingDecision($query)
    {
        return $query->whereNotIn('status', self::DECIDED_STATUSES);
    }

    // Checks if it is pending.
    public function isPending()        { return $this->status === 'pending'; }
    // Checks if a partial offer was made.
    public function isPartialOffered() { return $this->status === 'partial_offered'; }
    // Checks if it is approved.
    public function isApproved()       { return $this->status === 'approved'; }
    // Checks if it is disapproved.
    public function isDisapproved()    { return $this->status === 'disapproved'; }
    // Checks if it is cancelled.
    public function isCancelled()      { return $this->status === 'cancelled'; }

    // Checks if it was delivered but not yet confirmed.
    public function isAwaitingConfirmation(): bool
    {
        return $this->delivered_at !== null && $this->confirmed_received_at === null;
    }

    // Checks if receipt was confirmed.
    public function isConfirmedReceived(): bool
    {
        return $this->confirmed_received_at !== null;
    }

    // Gets the items submitted together with it, which share one printed PR. Closed items are left out.
    public function submittedTogether()
    {
        return static::where('requester_id', $this->requester_id)
            ->where('activity_id', $this->activity_id)
            ->where('purpose', $this->purpose)
            ->whereBetween('created_at', [$this->created_at->copy()->subSeconds(3), $this->created_at->copy()->addSeconds(3)])
            ->where(fn($query) => $query->whereKey($this->id)->orWhereNotIn('status', ['disapproved', 'cancelled']))
            ->orderBy('id')->get();
    }

    // Gets the name of the person who asked for it, or of the account on older requests.
    public function getRequestedByAttribute(): string
    {
        return $this->requester_name ?: ($this->requester->name ?? '—');
    }

    // Gets the PR number.
    public function getPrNoAttribute(): string
    {
        return 'PR-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    // Gets the quantity that still needs a PO.
    public function procurementShortfall(): int
    {
        if ($this->legacy_stock_flow) {
            return match($this->status) {
                'disapproved', 'cancelled' => (int) $this->quantity_requested,
                'partial_agreed'           => max(0, $this->quantity_requested - (int) $this->quantity_approved),
                default                    => 0,
            };
        }

        return $this->status === 'approved' ? (int) $this->quantity_requested : 0;
    }

    // Gets its current PO, ignoring rejected and cancelled ones.
    public function activePurchaseOrder(): ?PurchaseOrder
    {
        return $this->purchaseOrders
            ->reject(fn($po) => in_array($po->status, ['rejected', 'cancelled'], true))
            ->sortByDesc('id')
            ->first();
    }

    // Gets the current step of the request and whose turn it is.
    public function procurementProgress(): ?array
    {
        if ($this->legacy_stock_flow || in_array($this->status, ['disapproved', 'cancelled'], true)) {
            return null;
        }

        $po  = $this->status === 'approved' ? $this->activePurchaseOrder() : null;
        $iar = $po?->iar;
        $ris = $iar?->activeRis();

        [$stage, $step, $todo, $label, $actor] = match(true) {
            $this->status === 'pending'                       => ['pr_review',        0, 'Approve or disapprove this PR',   'Waiting for Supply Office approval', 'admin'],
            !$po                                              => ['raise_po',         1, 'Raise a Purchase Order',          'Waiting for CCIS to raise the PO',   'ccis'],
            $po->status === 'pending'                         => ['po_review',        1, 'Review the Purchase Order',       'PO waiting for approval',            'admin'],
            in_array($po->status, ['approved', 'processing']) => ['po_delivery',      2, 'Process and deliver the PO',      'Awaiting supplier delivery',         'admin'],
            !$iar                                             => ['po_delivery',      2, 'Process and deliver the PO',      'Awaiting supplier delivery',         'admin'],
            $iar->status === 'for_inspection'                 => ['inspection',       3, 'Inspect the delivery (IAR)',      'Waiting for CCIS to inspect the delivery', 'ccis'],
            $iar->status === 'rejected'                       => ['redelivery',       3, 'Redeliver the correct item',      'Rejected on inspection, waiting for redelivery', 'admin'],
            !$ris                                             => ['request_ris',      4, 'Request issue (RIS)',             'Waiting for CCIS to request issue',  'ccis'],
            $ris->status === 'pending'                        => ['ris_review',       4, 'Issue the items (RIS)',           'Waiting to be issued',               'admin'],
            !$ris->received_at                                => ['confirm_receipt',  5, 'Confirm you received the items',  'Waiting for CCIS to confirm receipt', 'ccis'],
            default                                           => ['received',         6, 'Completed',                       'Completed',                          ''],
        };

        return compact('stage', 'step', 'todo', 'label', 'actor', 'po', 'iar', 'ris');
    }

    // Gets the status label.
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending'         => 'Pending',
            'reviewing'       => 'Under Review',
            'approved'        => 'Approved',
            'partial_offered' => 'Partial Offer',
            'partial_agreed'  => 'Partial Agreed',
            'disapproved'     => 'Disapproved',
            'cancelled'       => 'Cancelled',
            default           => ucfirst($this->status),
        };
    }

    // Gets the unit cost times quantity.
    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->unit_cost ?? 0) * $this->quantity_requested;
    }
}