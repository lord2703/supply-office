<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepartmentInventory extends Model
{
    protected $fillable = [
        'department_id', 'inventory_item_id', 'quantity',
    ];

    public function department()    { return $this->belongsTo(Department::class); }
    public function inventoryItem()  { return $this->belongsTo(InventoryItem::class); }

    /**
     * Add to this department's quantity of an item, creating the row if needed.
     */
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