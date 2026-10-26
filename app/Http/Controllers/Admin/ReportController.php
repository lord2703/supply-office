<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Transaction;
use App\Support\CsvExport;
use Illuminate\Http\Request;

// Supply Office reports.
class ReportController extends Controller
{
    // Shows the reports page.
    public function index(Request $request)
    {
        [$dateFrom, $dateTo] = $this->dateRange($request);

        return view('admin.reports', [
            'items'           => $this->inventoryItems(),
            'iurTransactions' => $this->iurTransactions($dateFrom, $dateTo),
            'dateFrom'        => $dateFrom,
            'dateTo'          => $dateTo,
        ]);
    }

    // Shows the printable report.
    public function printView(Request $request)
    {
        if ($request->input('type') === 'iur') {
            [$dateFrom, $dateTo] = $this->dateRange($request);

            return view('admin.prints.report-iur-print', [
                'transactions' => $this->iurTransactions($dateFrom, $dateTo),
                'dateFrom'     => $dateFrom,
                'dateTo'       => $dateTo,
            ]);
        }

        return view('admin.prints.report-print', ['items' => $this->inventoryItems()]);
    }

    // Downloads the report as a CSV file.
    public function export(Request $request)
    {
        if ($request->input('type') === 'iur') {
            [$dateFrom, $dateTo] = $this->dateRange($request);
            $transactions = $this->iurTransactions($dateFrom, $dateTo);

            return $this->csv('IUR_', ['TXN ID', 'Date', 'Item', 'Category', 'Qty', 'Unit', 'Recipient', 'Processed By', 'Remarks'],
                $transactions->map(fn($txn) => [
                    $txn->txn_no,
                    $txn->created_at->format('m/d/Y'),
                    $txn->inventoryItem->name     ?? '—',
                    $txn->inventoryItem->category ?? '—',
                    $txn->quantity,
                    $txn->inventoryItem->unit     ?? '—',
                    $txn->recipient,
                    $txn->processor->name         ?? '—',
                    $txn->remarks                 ?? '—',
                ]));
        }

        return $this->csv('inventory_', ['#', 'Item Name', 'Category', 'Unit', 'Quantity', 'Reorder Level', 'Status'],
            $this->inventoryItems()->values()->map(fn($item, $i) => [
                $i + 1, $item->name, $item->category, $item->unit, $item->quantity, $item->reorder_level, $item->status,
            ]));
    }

    // Gets the date range of the report.
    private function dateRange(Request $request): array
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
        ]);

        return [$request->input('date_from'), $request->input('date_to')];
    }

    // Gets the inventory items for the report.
    private function inventoryItems()
    {
        return InventoryItem::orderBy('category')->orderBy('name')->get();
    }

    // Gets the stock-outs for the Issue Utilization Report.
    private function iurTransactions(?string $dateFrom, ?string $dateTo)
    {
        return Transaction::issued()->with(['inventoryItem', 'processor'])
            ->when($dateFrom, fn($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest()->get();
    }

    // Downloads rows as a CSV file.
    private function csv(string $filePrefix, array $header, iterable $rows)
    {
        return CsvExport::download($filePrefix, $header, $rows);
    }
}
