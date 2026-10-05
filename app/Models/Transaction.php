<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'inventory_item_id', 'department_id',
        'processed_by', 'quantity',
        'recipient', 'remarks', 'type',
    ];

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function getTxnNoAttribute(): string
    {
        return 'TXN-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Stock-outs written by the procurement flow (an issued RIS, or a
     * legacy partial-offer delivery). Deleting one would put stock back
     * while the RIS still says "issued", so only manual ones are deletable.
     */
    public function isFromProcurement(): bool
    {
        return (bool) preg_match('/^(RIS-\d+ issued|Partial request delivered:)/', (string) $this->remarks);
    }
}
