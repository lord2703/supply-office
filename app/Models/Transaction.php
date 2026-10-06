<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Stock-out transaction.
class Transaction extends Model
{
    protected $fillable = [
        'inventory_item_id', 'department_id',
        'processed_by', 'quantity',
        'recipient', 'remarks', 'type',
    ];

    // Gets the inventory item.
    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    // Gets the department.
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    // Gets the admin who recorded it.
    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    // Gets the transaction number.
    public function getTxnNoAttribute(): string
    {
        return 'TXN-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    // Checks if it was made by the procurement process.
    public function isFromProcurement(): bool
    {
        return (bool) preg_match('/^(RIS-\d+ issued|Partial request delivered:)/', (string) $this->remarks);
    }
}
