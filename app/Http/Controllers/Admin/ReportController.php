<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Transaction;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // ── Inventory Report ─────────────────────────────
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();

        // ── IUR (Issue Utilization Report) ───────────────
        $deptFilter  = $request->get('dept');
        $dateFrom    = $request->get('date_from');
        $dateTo      = $request->get('date_to');

        $iurQuery = Transaction::with(['inventoryItem', 'department', 'processor'])
            ->latest();

        if ($deptFilter) {
            $iurQuery->where('department_id', $deptFilter);
        }
        if ($dateFrom) {
            $iurQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $iurQuery->whereDate('created_at', '<=', $dateTo);
        }

        $iurTransactions = $iurQuery->get();
        $departments     = Department::orderBy('name')->get();

        // IUR Summary per department
        $iurSummary = $iurTransactions->groupBy(fn($t) => $t->department->name ?? 'Unknown')
            ->map(fn($txns) => [
                'total_transactions' => $txns->count(),
                'total_qty'          => $txns->sum('quantity'),
            ]);

        return view('admin.reports', compact(
            'items',
            'iurTransactions', 'iurSummary',
            'departments',
            'deptFilter', 'dateFrom', 'dateTo'
        ));
    }

    public function printView(Request $request)
    {
        $type = $request->get('type', 'inventory');

        if ($type === 'iur') {
            $deptFilter = $request->get('dept');
            $dateFrom   = $request->get('date_from');
            $dateTo     = $request->get('date_to');

            $query = Transaction::with(['inventoryItem', 'department', 'processor'])->latest();
            if ($deptFilter)  $query->where('department_id', $deptFilter);
            if ($dateFrom)    $query->whereDate('created_at', '>=', $dateFrom);
            if ($dateTo)      $query->whereDate('created_at', '<=', $dateTo);

            $transactions = $query->get();
            $deptName     = $deptFilter
                ? optional(\App\Models\Department::find($deptFilter))->name
                : 'All Departments';

            return view('admin.prints.report-iur-print', compact('transactions', 'deptName', 'dateFrom', 'dateTo'));
        }

        // Default: Inventory Report
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();
        return view('admin.prints.report-print', compact('items'));
    }

    public function export(Request $request)
    {
        $type = $request->get('type', 'inventory');

        if ($type === 'iur') {
            $transactions = Transaction::with(['inventoryItem', 'department', 'processor'])
                ->when($request->dept,      fn($q) => $q->where('department_id', $request->dept))
                ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
                ->when($request->date_to,   fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
                ->latest()->get();

            $headers = [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => 'attachment; filename="IUR_' . now()->format('Ymd_His') . '.csv"',
            ];

            $callback = function () use ($transactions) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['TXN ID', 'Date', 'Item', 'Category', 'Qty', 'Unit', 'Department', 'Recipient', 'Processed By', 'Remarks']);
                foreach ($transactions as $txn) {
                    fputcsv($file, [
                        'TXN-' . str_pad($txn->id, 3, '0', STR_PAD_LEFT),
                        $txn->created_at->format('m/d/Y'),
                        $txn->inventoryItem->name     ?? '—',
                        $txn->inventoryItem->category ?? '—',
                        $txn->quantity,
                        $txn->inventoryItem->unit     ?? '—',
                        $txn->department->name        ?? '—',
                        $txn->recipient,
                        $txn->processor->name         ?? '—',
                        $txn->remarks                 ?? '—',
                    ]);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        // Default: Inventory export
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="inventory_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($items) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['#', 'Item Name', 'Category', 'Unit', 'Quantity', 'Reorder Level', 'Status']);
            foreach ($items as $i => $item) {
                $status = $item->quantity == 0 ? 'Out of Stock'
                    : ($item->quantity <= $item->reorder_level ? 'Low Stock' : 'In Stock');
                fputcsv($file, [$i + 1, $item->name, $item->category, $item->unit, $item->quantity, $item->reorder_level, $status]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}