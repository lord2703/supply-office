<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

// Purchase Order (PO).
class PurchaseOrder extends Model {
    protected $fillable = [
        'item_request_id', 'item_description',
        'category', 'unit', 'quantity', 'unit_cost', 'total_cost',
        'remarks', 'review_remarks', 'delivery_terms', 'status', 'iar_generated',
        'created_by', 'approved_by', 'approved_at',
        'processing_at', 'delivered_at', 'signatory',
    ];
    protected $casts = [
        'delivered_at'  => 'datetime',
        'approved_at'   => 'datetime',
        'processing_at' => 'datetime',
        'iar_generated' => 'boolean',
    ];

    // Gets the Purchase Request it was made from.
    public function itemRequest()     { return $this->belongsTo(ItemRequest::class); }
    // Gets the user who made it.
    public function creator()         { return $this->belongsTo(User::class, 'created_by'); }
    // Gets the admin who approved it.
    public function approver()        { return $this->belongsTo(User::class, 'approved_by'); }
    // Gets its IAR.
    public function iar()             { return $this->hasOne(Iar::class); }

    // Checks if it is pending.
    public function isPending()  { return $this->status === 'pending'; }
    // Checks if it is rejected.
    public function isRejected() { return $this->status === 'rejected'; }

    // Gets the PO number.
    public function getPoNoAttribute(): string
    {
        return 'PO-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }
}