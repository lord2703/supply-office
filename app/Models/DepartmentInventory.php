<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A department's stock of an item.
class DepartmentInventory extends Model
{
    protected $fillable = [
        'department_id', 'inventory_item_id', 'quantity',
    ];

    // Gets the department.
    public function department()    { return $this->belongsTo(Department::class); }
    // Gets the item.
    public function inventoryItem()  { return $this->belongsTo(InventoryItem::class); }

    // Adds to a department's stock of an item.
    public static function addStock(int $departmentId, int $inventoryItemId, int $quantity): self
    {
        $row = static::firstOrCreate(
            ['department_id' => $departmentId, 'inventory_item_id' => $inventoryItemId],
            ['quantity' => 0]
        );
        $row->increment('quantity', $quantity);
        return $row;
    }
}