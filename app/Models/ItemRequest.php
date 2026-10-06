<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemRequest extends Model
{
    /** Statuses where the Supply Office has decided; anything else counts as "pending". */
    public const DECIDED_STATUSES = ['approved', 'disapproved', 'cancelled'];

    protected $fillable = [
        'requester_id', 'inventory_item_id', 'department_id', 'activity_id', 'is_custom_item',
        'item_description', 'category', 'unit',
        'quantity_requested', 'quantity_approved', 'unit_cost',
        'purpose', 'needed_date', 'remarks',
        'status', 'handled_by', 'ppmp_message', 'handled_at',
        // Old stock flow: when the Supply Office delivered it and CCIS confirmed receipt.
        'delivered_at', 'delivered_by', 'confirmed_received_at',
        // True while the request has an active Purchase Order.
        'po_generated',
        // Requests handled by the old 'approve from stock' flow.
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

    public function requester()     { return $this->belongsTo(User::class, 'requester_id'); }
    public function handler()       { return $this->belongsTo(User::class, 'handled_by'); }
    public function deliverer()     { return $this->belongsTo(User::class, 'delivered_by'); }
    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
    public function department()    { return $this->belongsTo(Department::class); }
    public function activity()      { return $this->belongsTo(Activity::class); }
    public function messages()      { return $this->hasMany(RequestMessage::class)->orderBy('created_at'); }
    public function purchaseOrders(){ return $this->hasMany(PurchaseOrder::class); }
    public function requisitions()  { return $this->hasMany(Ris::class); }

    public function scopeAwaitingDecision($query)
    {
        return $query->whereNotIn('status', self::DECIDED_STATUSES);
    }

    public function isPending()        { return $this->status === 'pending'; }
    public function isPartialOffered() { return $this->status === 'partial_offered'; }
    public function isApproved()       { return $this->status === 'approved'; }
    public function isDisapproved()    { return $this->status === 'disapproved'; }
    public function isCancelled()      { return $this->status === 'cancelled'; }

    /** Delivered by admin but not yet confirmed received by CCIS. */
    public function isAwaitingConfirmation(): bool
    {
        return $this->delivered_at !== null && $this->confirmed_received_at === null;
    }

    public function isConfirmedReceived(): bool
    {
        return $this->confirmed_received_at !== null;
    }

    public function getPrNoAttribute(): string
    {
        return 'PR-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * How much of this request needs a Purchase Order: all of an approved
     * request, or the part stock couldn't cover for old stock-flow requests.
     */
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

    /**
     * The request's current Purchase Order, ignoring rejected and cancelled ones.
     */
    public function activePurchaseOrder(): ?PurchaseOrder
    {
        return $this->purchaseOrders
            ->reject(fn($po) => in_array($po->status, ['rejected', 'cancelled'], true))
            ->sortByDesc('id')
            ->first();
    }

    /**
     * Where this PR is in PR → PO → Delivered → IAR → RIS → Received, and
     * whose move it is. Null for closed requests and legacy stock-flow ones.
     * Needs purchaseOrders.iar.requisitions loaded to avoid extra queries.
     *
     * @return array{stage:string, step:int, todo:string, label:string, actor:string, po:?PurchaseOrder, iar:?Iar, ris:?Ris}|null
     */
    public function procurementProgress(): ?array
    {
        if ($this->legacy_stock_flow || in_array($this->status, ['disapproved', 'cancelled'], true)) {
            return null;
        }

        $po  = $this->status === 'approved' ? $this->activePurchaseOrder() : null;
        $iar = $po?->iar;
        $ris = $iar?->activeRis();

        // $todo is shown to the side whose turn it is, $label to the other side.
        [$stage, $step, $todo, $label, $actor] = match(true) {
            $this->status === 'pending'                       => ['pr_review',        0, 'Approve or disapprove this PR',   'Waiting for Supply Office approval', 'admin'],
            !$po                                              => ['raise_po',         1, 'Raise a Purchase Order',          'Waiting for CCIS to raise the PO',   'ccis'],
            $po->status === 'pending'                         => ['po_review',        1, 'Review the Purchase Order',       'PO waiting for approval',            'admin'],
            in_array($po->status, ['approved', 'processing']) => ['po_delivery',      2, 'Process and deliver the PO',      'Awaiting supplier delivery',         'admin'],
            // The IAR is created when the Supply Office marks the PO delivered.
            !$iar                                             => ['po_delivery',      2, 'Process and deliver the PO',      'Awaiting supplier delivery',         'admin'],
            $iar->status === 'for_inspection'                 => ['inspection',       3, 'Inspect the delivery (IAR)',      'Waiting for CCIS to inspect the delivery', 'ccis'],
            $iar->status === 'rejected'                       => ['redelivery',       3, 'Redeliver the correct item',      'Rejected on inspection — waiting for redelivery', 'admin'],
            !$ris                                             => ['request_ris',      4, 'Request issue (RIS)',             'Waiting for CCIS to request issue',  'ccis'],
            $ris->status === 'pending'                        => ['ris_review',       4, 'Issue the items (RIS)',           'Waiting to be issued',               'admin'],
            !$ris->received_at                                => ['confirm_receipt',  5, 'Confirm you received the items',  'Waiting for CCIS to confirm receipt', 'ccis'],
            default                                           => ['received',         6, 'Completed',                       'Completed',                          ''],
        };

        return compact('stage', 'step', 'todo', 'label', 'actor', 'po', 'iar', 'ris');
    }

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

    /** Mirrors the PPMP Excel's per-line "Total Amount" (Unit Cost × Qty). */
    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->unit_cost ?? 0) * $this->quantity_requested;
    }
}