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
    ];

    protected $casts = [
        'needed_date'    => 'date',
        'handled_at'     => 'datetime',
        'is_custom_item' => 'boolean',
        'unit_cost'      => 'decimal:2',
    ];

    public function requester()     { return $this->belongsTo(User::class, 'requester_id'); }
    public function handler()       { return $this->belongsTo(User::class, 'handled_by'); }
    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
    public function department()    { return $this->belongsTo(Department::class); }
    public function activity()      { return $this->belongsTo(Activity::class); }
    public function messages()      { return $this->hasMany(RequestMessage::class)->orderBy('created_at'); }

    public function isPending()        { return $this->status === 'pending'; }
    public function isPartialOffered() { return $this->status === 'partial_offered'; }
    public function isApproved()       { return $this->status === 'approved'; }
    public function isDisapproved()    { return $this->status === 'disapproved'; }
    public function isCancelled()      { return $this->status === 'cancelled'; }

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