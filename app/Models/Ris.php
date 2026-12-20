<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

// Requisition and Issue Slip (RIS).
class Ris extends Model {
    protected $fillable = [
        'inventory_item_id','department_id','requested_by',
        'issued_by','quantity_requested','quantity_issued',
        'purpose','remarks','status','issued_at',
        'item_request_id','iar_id',
        'received_at','requester_name','requester_title',
    ];
    protected $casts = ['issued_at' => 'datetime', 'received_at' => 'datetime'];

    // Gets the inventory item.
    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
    // Gets the department.
    public function department()    { return $this->belongsTo(Department::class); }
    // Gets the user who requested it.
    public function requestedBy()   { return $this->belongsTo(User::class, 'requested_by'); }
    // Gets the admin who issued it.
    public function issuedBy()      { return $this->belongsTo(User::class, 'issued_by'); }
    // Gets the Purchase Request.
    public function itemRequest()   { return $this->belongsTo(ItemRequest::class); }
    // Gets the IAR it was made from.
    public function iar()           { return $this->belongsTo(Iar::class); }

    // Gets the name of the person who asked for it, or of the account on older requisitions.
    public function getRequesterAttribute(): string
    {
        return $this->requester_name ?: ($this->requestedBy->name ?? '—');
    }

    // Gets the RIS number.
    public function getRisNoAttribute(): string
    {
        return 'RIS-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    // Gets the status label.
    public function getStatusLabelAttribute(): string
    {
        return $this->received_at ? 'Received' : ucfirst($this->status);
    }

    // Checks if it was issued but not yet confirmed received.
    public function isAwaitingReceipt(): bool
    {
        return $this->status === 'issued' && $this->received_at === null;
    }
}