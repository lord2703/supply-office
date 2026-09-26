<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Iar extends Model {
    protected $fillable = [
        'purchase_order_id','item_description',
        'quantity_delivered','quantity_accepted','delivery_type',
        'remarks','status','inspected_by','inspected_at','created_by',
        'rejection_reason','redelivery_count','redelivered_at',
    ];
    protected $casts = ['inspected_at' => 'datetime', 'redelivered_at' => 'datetime'];

    public function getIarNoAttribute(): string
    {
        return 'IAR-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    public function purchaseOrder() { return $this->belongsTo(PurchaseOrder::class); }
    public function inspector()     { return $this->belongsTo(User::class, 'inspected_by'); }
    public function creator()       { return $this->belongsTo(User::class, 'created_by'); }
    public function requisitions()  { return $this->hasMany(Ris::class); }

    public function isAccepted(): bool
    {
        return in_array($this->status, ['accepted', 'partial'], true);
    }

    /** The RIS issuing this delivery, ignoring denied ones (those can be re-requested). */
    public function activeRis(): ?Ris
    {
        return $this->requisitions->where('status', '!=', 'denied')->sortByDesc('id')->first();
    }
}