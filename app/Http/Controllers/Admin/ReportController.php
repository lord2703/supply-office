<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // ── Inventory Report ─────────────────────────────
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();

        // ── IUR (Issue Utilization Report) ───────────────
        $dateFrom    = $request->get('date_from');
        $dateTo      = $request->get('date_to');

        $iurQuery = Transaction::with(['inventoryItem', 'processor'])
            ->latest();

        if ($dateFrom) {
            $iurQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $iurQuery->whereDate('created_at', '<=', $dateTo);
        }

        $iurTransactions = $iurQuery->get();

        return view('admin.reports', compact(
            'items',
            'iurTransactions',
            'dateFrom', 'dateTo'
        ));
    }

    public function printView(Request $request)
    {
        $type = $request->get('type', 'inventory');

        if ($type === 'iur') {
            $dateFrom   = $request->get('date_from');
            $dateTo     = $request->get('date_to');

            $query = Transaction::with(['inventoryItem', 'processor'])->latest();
            if ($dateFrom)    $query->whereDate('created_at', '>=', $dateFrom);
            if ($dateTo)      $query->whereDate('created_at', '<=', $dateTo);

            $transactions = $query->get();

            return view('admin.prints.report-iur-print', compact('transactions', 'dateFrom', 'dateTo'));
        }

        // Default: Inventory Report
        $items = InventoryItem::orderBy('category')->orderBy('name')->get();
        return view('admin.prints.report-print', compact('items'));
    }

    public function export(Request $request)
    {
        $type = $request->get('type', 'inventory');

        if ($type === 'iur') {
            $transactions = Transaction::with(['inventoryItem', 'processor'])
                ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
                ->when($request->date_to,   fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
                ->latest()->get();

            $headers = [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => 'attachment; filename="IUR_' . now()->format('Ymd_His') . '.csv"',
            ];

            $callback = function () use ($transactions) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['TXN ID', 'Date', 'Item', 'Category', 'Qty', 'Unit', 'Recipient', 'Processed By', 'Remarks']);
                foreach ($transactions as $txn) {
                    fputcsv($file, [
                        'TXN-' . str_pad($txn->id, 3, '0', STR_PAD_LEFT),
                        $txn->created_at->format('m/d/Y'),
                        $txn->inventoryItem->name     ?? '—',
                        $txn->inventoryItem->category ?? '—',
                        $txn->quantity,
                        $txn->inventoryItem->unit     ?? '—',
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