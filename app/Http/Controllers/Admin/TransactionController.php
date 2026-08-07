<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\InventoryItem;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    /**
     * The system now serves CCIS only, so every transaction is scoped to the
     * single CCIS department record instead of asking the user to pick one.
     */
    private function ccisDepartmentId(): int
    {
        return Department::firstOrCreate(
            ['name' => 'CCIS'],
            ['description' => 'College of Computing and Information Sciences']
        )->id;
    }

    public function index()
    {
        $transactions = Transaction::with(['inventoryItem', 'department'])
                        ->latest()->paginate(15);
        $items        = InventoryItem::where('quantity', '>', 0)->orderBy('name')->get();

        $totalTxn   = Transaction::count();
        $todayTxn   = Transaction::whereDate('created_at', today())->count();
        $totalIssued = Transaction::sum('quantity');

        return view('admin.transactions', compact(
            'transactions', 'items',
            'totalTxn', 'todayTxn', 'totalIssued'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity'          => 'required|integer|min:1',
            'recipient'         => 'required|string|max:255',
            'remarks'           => 'nullable|string|max:500',
        ]);

        $item = InventoryItem::findOrFail($data['inventory_item_id']);

        if ($item->quantity < $data['quantity']) {
            return back()->withErrors([
                'quantity' => "Insufficient stock. Available: {$item->quantity} {$item->unit}."
            ])->withInput();
        }

        DB::transaction(function () use ($data, $item) {
            $item->decrement('quantity', $data['quantity']);
            Transaction::create([
                ...$data,
                'department_id' => $this->ccisDepartmentId(),
                'ppmp_id'      => null,
                'processed_by' => Auth::id(),
                'type'         => 'stock_out',
            ]);
        });

        return back()->with('success', 'Transaction recorded successfully.');
    }

    public function destroy(Transaction $txn)
    {
        DB::transaction(function () use ($txn) {
            if ($txn->inventoryItem) {
                $txn->inventoryItem->increment('quantity', $txn->quantity);
            }
            $txn->delete();
        });
        return back()->with('success', 'Transaction deleted and stock restored.');
    }

    public function printView()
    {
        $transactions = Transaction::with(['inventoryItem', 'department'])->latest()->get();
        return view('admin.prints.transaction-print', compact('transactions'));
    }

    public function export()
    {
        $transactions = Transaction::with(['inventoryItem', 'department'])->latest()->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="transactions_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($transactions) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['TXN ID', 'Date', 'Item', 'Category', 'Quantity', 'Unit', 'Department', 'Recipient', 'Remarks', 'Processed By']);
            foreach ($transactions as $txn) {
                fputcsv($file, [
                    'TXN-' . str_pad($txn->id, 3, '0', STR_PAD_LEFT),
                    $txn->created_at->format('m/d/Y h:i A'),
                    $txn->inventoryItem->name    ?? '—',
                    $txn->inventoryItem->category ?? '—',
                    $txn->quantity,
                    $txn->inventoryItem->unit    ?? '—',
                    $txn->department->name       ?? '—',
                    $txn->recipient,
                    $txn->remarks                ?? '—',
                    $txn->processor->name        ?? '—',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function liveData()
    {
        return response()->json([
            'total'        => \App\Models\Transaction::count(),
            'today'        => \App\Models\Transaction::whereDate('created_at', today())->count(),
            'total_issued' => \App\Models\Transaction::sum('quantity'),
        ]);
    }
}