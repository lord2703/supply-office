<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model {
    protected $fillable = [
        'purchase_request_id','supplier_id','item_description',
        'category','unit','quantity','unit_cost','total_cost',
        'remarks','status','iar_generated','created_by','delivered_at',
    ];
    protected $casts = ['delivered_at' => 'datetime', 'iar_generated' => 'boolean'];

    public function purchaseRequest() { return $this->belongsTo(PurchaseRequest::class); }
    public function supplier()        { return $this->belongsTo(Supplier::class); }
    public function creator()         { return $this->belongsTo(User::class, 'created_by'); }
    public function iar()             { return $this->hasOne(Iar::class); }
}