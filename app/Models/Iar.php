<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Iar extends Model {
    protected $fillable = [
        'purchase_order_id','supplier_id','item_description',
        'quantity_delivered','quantity_accepted','delivery_type',
        'remarks','status','inspected_by','inspected_at','created_by',
    ];
    protected $casts = ['inspected_at' => 'datetime'];

    public function purchaseOrder() { return $this->belongsTo(PurchaseOrder::class); }
    public function supplier()      { return $this->belongsTo(Supplier::class); }
    public function inspector()     { return $this->belongsTo(User::class, 'inspected_by'); }
    public function creator()       { return $this->belongsTo(User::class, 'created_by'); }
}