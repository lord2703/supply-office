<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Transaction;

// Supply Office dashboard.
class DashboardController extends Controller
{
    // Shows the dashboard.
    public function index()
    {
        $totalItems = InventoryItem::count();
        $totalStock = InventoryItem::sum('quantity');
        $lowStock   = InventoryItem::where('quantity', '>', 0)
                        ->whereColumn('quantity', '<=', 'reorder_level')->count();
        $outOfStock = InventoryItem::where('quantity', 0)->count();

        $categoryData = InventoryItem::selectRaw('category, SUM(quantity) as total')
                        ->groupBy('category')->get();

        $trendData = Transaction::where('type', 'stock_out')->selectRaw('DATE(created_at) as date, SUM(quantity) as total')
                        ->where('created_at', '>=', now()->subDays(7))
                        ->groupBy('date')->orderBy('date')->get();

        $recentTransactions = Transaction::where('type', 'stock_out')->with(['inventoryItem', 'department'])
                        ->latest()->limit(10)->get();

        return view('admin.dashboard', compact(
            'totalItems', 'totalStock', 'lowStock', 'outOfStock',
            'categoryData', 'trendData', 'recentTransactions'
        ));
    }
}