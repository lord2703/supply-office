<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentInventory;

// CCIS inventory.
class InventoryController extends Controller
{
    // Shows the CCIS inventory page.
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
