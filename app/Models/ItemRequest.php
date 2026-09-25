<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemRequest extends Model
{
    protected $fillable = [
        'requester_id', 'inventory_item_id', 'department_id', 'activity_id', 'is_custom_item',
        'item_description', 'category', 'unit',
        'quantity_requested', 'quantity_approved', 'unit_cost',
        'purpose', 'needed_date', 'remarks',
        'status', 'handled_by', 'ppmp_message', 'handled_at',
        // ── Delivery confirmation: admin marks delivered, CCIS (the
        // department secretary) confirms actual physical receipt. ──
        'delivered_at', 'delivered_by', 'confirmed_received_at',
        // Set once CCIS raises a Purchase Order for the part of this
        // request the Supply Office couldn't fill from stock.
        'po_generated',
    ];

    protected $casts = [
        'needed_date'            => 'date',
        'handled_at'             => 'datetime',
        'is_custom_item'         => 'boolean',
        'unit_cost'              => 'decimal:2',
        'delivered_at'           => 'datetime',
        'confirmed_received_at'  => 'datetime',
        'po_generated'           => 'boolean',
    ];

    public function requester()     { return $this->belongsTo(User::class, 'requester_id'); }
    public function handler()       { return $this->belongsTo(User::class, 'handled_by'); }
    public function deliverer()     { return $this->belongsTo(User::class, 'delivered_by'); }
    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
    public function department()    { return $this->belongsTo(Department::class); }
    public function activity()      { return $this->belongsTo(Activity::class); }
    public function messages()      { return $this->hasMany(RequestMessage::class)->orderBy('created_at'); }
    public function purchaseOrders(){ return $this->hasMany(PurchaseOrder::class); }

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
     * How much of this request stock couldn't cover — what a Purchase
     * Order would need to procure. Zero when fully supplied from stock
     * or still awaiting the Supply Office's decision.
     */
    public function procurementShortfall(): int
    {
        return match($this->status) {
            'disapproved', 'cancelled' => (int) $this->quantity_requested,
            'partial_agreed'           => max(0, $this->quantity_requested - (int) $this->quantity_approved),
            default                    => 0,
        };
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