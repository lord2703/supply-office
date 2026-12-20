<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\Ris;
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

        return view('admin.reports', $this->risReport($request) + [
            'tab'             => in_array($request->input('tab'), ['iur', 'ris'], true) ? $request->input('tab') : ($dateFrom || $dateTo ? 'iur' : 'inventory'),
            'items'           => $this->inventoryItems(),
            'iurTransactions' => $this->iurTransactions($dateFrom, $dateTo),
            'dateFrom'        => $dateFrom,
            'dateTo'          => $dateTo,
            'filters'         => $this->filters($request),
        ]);
    }

    // Shows the printable report.
    public function printView(Request $request)
    {
        $filters = $this->filters($request);

        if ($request->input('type') === 'ris') {
            return view('admin.prints.report-ris-print', $this->risReport($request));
        }

        if ($request->input('type') === 'iur') {
            [$dateFrom, $dateTo] = $this->dateRange($request);

            return view('admin.prints.report-iur-print', [
                'transactions' => $this->filterIur($this->iurTransactions($dateFrom, $dateTo), $filters),
                'dateFrom'     => $dateFrom,
                'dateTo'       => $dateTo,
                'filters'      => $filters,
            ]);
        }

        return view('admin.prints.report-print', [
            'items'   => $this->filterInventory($this->inventoryItems(), $filters),
            'filters' => $filters,
        ]);
    }

    // Downloads the report as a CSV file.
    public function export(Request $request)
    {
        $filters = $this->filters($request);

        if ($request->input('type') === 'ris') {
            return $this->csv('CCIS_requisitions_', ['RIS No.', 'Date', 'PR No.', 'Item', 'Unit', 'Qty Requested', 'Qty Issued', 'Purpose', 'Requested By', 'Status'],
                $this->risReport($request)['requisitions']->map(fn($ris) => [
                    $ris->ris_no,
                    $ris->created_at->format('m/d/Y'),
                    $ris->itemRequest->pr_no    ?? '—',
                    $ris->inventoryItem->name   ?? '—',
                    $ris->inventoryItem->unit   ?? '—',
                    $ris->quantity_requested,
                    $ris->quantity_issued       ?? '—',
                    $ris->purpose,
                    $ris->requester,
                    $ris->status_label,
                ]));
        }

        if ($request->input('type') === 'iur') {
            [$dateFrom, $dateTo] = $this->dateRange($request);
            $transactions = $this->filterIur($this->iurTransactions($dateFrom, $dateTo), $filters);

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
            $this->filterInventory($this->inventoryItems(), $filters)->map(fn($item, $i) => [
                $i + 1, $item->name, $item->category, $item->unit, $item->quantity, $item->reorder_level, $item->status,
            ]));
    }

    // Gets the CCIS requisitions of the period, with their totals and the summary of each item.
    private function risReport(Request $request): array
    {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $status = $request->validate(['ris_status' => 'nullable|in:pending,issued,denied'])['ris_status'] ?? null;

        $requisitions = Ris::with(['inventoryItem', 'itemRequest', 'requestedBy'])
            ->where('department_id', Department::ccisId())
            ->when($dateFrom, fn($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($status,   fn($q) => $q->where('status', $status))
            ->latest()->latest('id')->get();

        $count = $requisitions->countBy('status');

        return [
            'requisitions' => $requisitions,
            'risStatus'    => $status,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'risSummary'   => [
                'total'   => $requisitions->count(),
                'pending' => $count['pending'] ?? 0,
                'issued'  => $count['issued'] ?? 0,
                'denied'  => $count['denied'] ?? 0,
                'items'   => $requisitions->groupBy('inventory_item_id')->map(fn($group) => [
                    'name'      => $group->first()->inventoryItem->name ?? '—',
                    'unit'      => $group->first()->inventoryItem->unit ?? '—',
                    'count'     => $group->count(),
                    'requested' => $group->sum('quantity_requested'),
                    'issued'    => $group->sum('quantity_issued'),
                ])->sortBy('name')->values(),
            ],
        ];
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

    // Gets the dropdown and search filters of the report.
    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'category'  => 'nullable|string|max:255',
            'recipient' => 'nullable|string|max:255',
            'status'    => 'nullable|in:In Stock,Low Stock,Out of Stock',
            'search'    => 'nullable|string|max:255',
        ]);

        return $filters + ['category' => null, 'recipient' => null, 'status' => null, 'search' => null];
    }

    // Keeps the inventory items that match the filters, the same way the page does.
    private function filterInventory($items, array $filters)
    {
        return $items->filter(fn($item) =>
            ($filters['category'] === null || $item->category === $filters['category'])
            && ($filters['status'] === null || $item->status === $filters['status'])
            && $this->matchesSearch($filters['search'], [
                $item->name, $item->category, $item->unit, $item->quantity, $item->reorder_level, $item->status,
            ])
        )->values();
    }

    // Keeps the issue records that match the filters, the same way the page does.
    private function filterIur($transactions, array $filters)
    {
        return $transactions->filter(fn($txn) =>
            ($filters['category'] === null || $txn->inventoryItem?->category === $filters['category'])
            && ($filters['recipient'] === null || $txn->recipient === $filters['recipient'])
            && $this->matchesSearch($filters['search'], [
                $txn->txn_no, $txn->created_at->format('m/d/Y'), $txn->inventoryItem?->name, $txn->inventoryItem?->category,
                $txn->quantity, $txn->inventoryItem?->unit, $txn->recipient, $txn->processor?->name, $txn->remarks,
            ])
        )->values();
    }

    // Checks if any column of a row contains the searched words.
    private function matchesSearch(?string $search, array $columns): bool
    {
        return $search === null
            || str_contains(mb_strtolower(implode("\n", $columns)), mb_strtolower($search));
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
