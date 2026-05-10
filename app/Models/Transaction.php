<?php
// app/Models/Transaction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'inventory_item_id', 'department_id', 'ppmp_id',
        'processed_by', 'quantity',
        'recipient', 'remarks', 'type',
    ];

    public function inventoryItem() {
        return $this->belongsTo(InventoryItem::class);
    }

    public function department() {
        return $this->belongsTo(Department::class);
    }

    public function processor() {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function ppmp() {
        return $this->belongsTo(Ppmp::class);
    }
}