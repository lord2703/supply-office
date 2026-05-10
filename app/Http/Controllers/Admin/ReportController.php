<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index()
    {
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();
        return view('admin.reports', compact('items'));
    }

    public function printView()
    {
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();
        return view('admin.report-print', compact('items'));
    }

    public function export()
    {
        $items   = InventoryItem::orderBy('category')->get();
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="inventory_report_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($items) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['#', 'Item Name', 'Category', 'Unit', 'Quantity', 'Min. Level', 'Status']);
            foreach ($items as $i => $item) {
                fputcsv($file, [
                    $i + 1,
                    $item->name,
                    $item->category,
                    $item->unit,
                    $item->quantity,
                    $item->reorder_level,
                    $item->status,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}