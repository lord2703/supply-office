<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Ris extends Model {
    protected $fillable = [
        'inventory_item_id','department_id','requested_by',
        'issued_by','quantity_requested','quantity_issued',
        'purpose','remarks','status','issued_at',
        // Set when raised from an accepted IAR — ties it back to the PR.
        'item_request_id','iar_id',
        // CCIS confirmed physical receipt (credited to My Inventory then).
        'received_at',
    ];
    protected $casts = ['issued_at' => 'datetime', 'received_at' => 'datetime'];

    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
    public function department()    { return $this->belongsTo(Department::class); }
    public function requestedBy()   { return $this->belongsTo(User::class, 'requested_by'); }
    public function issuedBy()      { return $this->belongsTo(User::class, 'issued_by'); }
    public function itemRequest()   { return $this->belongsTo(ItemRequest::class); }
    public function iar()           { return $this->belongsTo(Iar::class); }

    public function getRisNoAttribute(): string
    {
        return 'RIS-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    /** Issued by the Supply Office but not yet confirmed received by CCIS. */
    public function isAwaitingReceipt(): bool
    {
        return $this->status === 'issued' && $this->received_at === null;
    }
}