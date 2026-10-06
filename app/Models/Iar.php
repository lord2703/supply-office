<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

// Inspection and Acceptance Report (IAR).
class Iar extends Model {
    protected $fillable = [
        'purchase_order_id','item_description',
        'quantity_delivered','quantity_accepted','delivery_type',
        'remarks','status','inspected_by','inspected_at','created_by',
        'rejection_reason','redelivery_count','redelivered_at',
    ];
    protected $casts = ['inspected_at' => 'datetime', 'redelivered_at' => 'datetime'];

    // Gets the IAR number.
    public function getIarNoAttribute(): string
    {
        return 'IAR-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    // Gets its PO.
    public function purchaseOrder() { return $this->belongsTo(PurchaseOrder::class); }
    // Gets the user who inspected it.
    public function inspector()     { return $this->belongsTo(User::class, 'inspected_by'); }
    // Gets the user who created it.
    public function creator()       { return $this->belongsTo(User::class, 'created_by'); }
    // Gets the requisitions made from it.
    public function requisitions()  { return $this->hasMany(Ris::class); }

    // Checks if it is accepted.
    public function isAccepted(): bool
    {
        return in_array($this->status, ['accepted', 'partial'], true);
    }

    // Gets its current RIS, ignoring denied ones.
    public function activeRis(): ?Ris
    {
        return $this->requisitions->where('status', '!=', 'denied')->sortByDesc('id')->first();
    }
}