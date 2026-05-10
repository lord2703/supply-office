<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Ris extends Model {
    protected $fillable = [
        'inventory_item_id','department_id','requested_by',
        'issued_by','quantity_requested','quantity_issued',
        'purpose','remarks','status','issued_at',
    ];
    protected $casts = ['issued_at' => 'datetime'];

    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
    public function department()    { return $this->belongsTo(Department::class); }
    public function requestedBy()   { return $this->belongsTo(User::class, 'requested_by'); }
    public function issuedBy()      { return $this->belongsTo(User::class, 'issued_by'); }
}