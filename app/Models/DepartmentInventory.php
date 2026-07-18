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
     * Add to (or create) this department's on-hand quantity for an item.
     * Called whenever the Supply Office actually issues stock to a department —
     * currently only from RisController::issue().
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