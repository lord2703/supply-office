<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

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

    // The CCIS request (Purchase Request) this PO procures the shortfall of.
    public function itemRequest()     { return $this->belongsTo(ItemRequest::class); }
    public function creator()         { return $this->belongsTo(User::class, 'created_by'); }
    public function approver()        { return $this->belongsTo(User::class, 'approved_by'); }
    public function iar()             { return $this->hasOne(Iar::class); }

    public function isPending()  { return $this->status === 'pending'; }
    public function isRejected() { return $this->status === 'rejected'; }

    public function getPoNoAttribute(): string
    {
        return 'PO-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }
}