<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentInventory;

class InventoryController extends Controller
{
    // "My Inventory": what the CCIS department has received (credited when
    // CCIS confirms receipt of an issued RIS).
    public function index()
    {
        $stock = DepartmentInventory::where('department_id', Department::ccisId())
            ->where('quantity', '>', 0)
            ->with('inventoryItem')
            ->get()
            ->sortBy(fn($row) => $row->inventoryItem->name ?? '');

        return view('ccis.inventory', [
            'stock'      => $stock,
            'totalItems' => $stock->count(),
            'totalUnits' => $stock->sum('quantity'),
        ]);
    }
}
