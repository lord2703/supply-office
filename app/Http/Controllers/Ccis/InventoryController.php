<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentInventory;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    /**
     * The CCIS portal currently has no per-user department assignment
     * (users.department_id doesn't exist), so — same as
     * Ccis\RequestController — every CCIS user acts on behalf of the
     * single seeded "CCIS" department row.
     */
    private function departmentId(): ?int
    {
        return Auth::user()->department_id
            ?? Department::where('name', 'CCIS')->value('id');
    }

    public function index()
    {
        $departmentId = $this->departmentId();

        $stock = DepartmentInventory::where('department_id', $departmentId)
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