<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model {
    protected $fillable = [
        'ppmp_id','item_description','category','unit',
        'quantity','estimated_cost','quarter','fiscal_year',
        'remarks','status','po_generated','created_by','approved_by','approved_at',
    ];
    protected $casts = ['approved_at' => 'datetime', 'po_generated' => 'boolean'];

    public function ppmp()          { return $this->belongsTo(Ppmp::class); }
    public function creator()       { return $this->belongsTo(User::class, 'created_by'); }
    public function approver()      { return $this->belongsTo(User::class, 'approved_by'); }
    public function purchaseOrder() { return $this->hasOne(PurchaseOrder::class); }
}