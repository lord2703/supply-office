<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model {
    protected $fillable = [
        'ppmp_id','item_description','category','unit',
        'quantity','estimated_cost','quarter','fiscal_year',
        'remarks','review_remarks','status','po_generated',
        'created_by','approved_by','approved_at',
    ];
    protected $casts = ['approved_at' => 'datetime', 'po_generated' => 'boolean'];

    public function creator()       { return $this->belongsTo(User::class, 'created_by'); }
    public function approver()      { return $this->belongsTo(User::class, 'approved_by'); }
    public function purchaseOrder() { return $this->hasOne(PurchaseOrder::class); }

    public function isPending()  { return $this->status === 'pending'; }
    public function isApproved() { return in_array($this->status, ['approved', 'processing', 'completed'], true); }
    public function isRejected() { return $this->status === 'rejected'; }
}