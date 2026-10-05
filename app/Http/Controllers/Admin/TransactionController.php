<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index()
    {
        $transactions = Transaction::with(['inventoryItem', 'department'])
                        ->latest()->paginate(Setting::perPage());
        $items        = InventoryItem::where('quantity', '>', 0)->orderBy('name')->get();

        $totalTxn    = Transaction::count();
        $todayTxn    = Transaction::whereDate('created_at', today())->count();
        $totalIssued = Transaction::sum('quantity');

        return view('admin.transactions', compact(
            'transactions', 'items',
            'totalTxn', 'todayTxn', 'totalIssued'
        ));
    }

    // ── Manual stock-out (every transaction is filed under CCIS, the only
    // department this system serves). ──
    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity'          => 'required|integer|min:1',
            'recipient'         => 'required|string|max:255',
            'remarks'           => 'nullable|string|max:500',
        ]);

        // Locked and re-checked so two stock-outs at once can't overdraw it.
        $error = DB::transaction(function () use ($data) {
            $item = InventoryItem::lockForUpdate()->find($data['inventory_item_id']);
            if ($item->quantity < $data['quantity']) {
                return "Insufficient stock. Available: {$item->quantity} {$item->unit}.";
            }

            $item->decrement('quantity', $data['quantity']);
            Transaction::create([
                ...$data,
                'department_id' => Department::ccisId(),
                'processed_by'  => Auth::id(),
                'type'          => 'stock_out',
            ]);

            return null;
        });

        if ($error) {
            return back()->withErrors(['quantity' => $error])->withInput();
        }

        return back()->with('success', 'Transaction recorded successfully.');
    }

    public function destroy(Transaction $transaction)
    {
        if ($transaction->isFromProcurement()) {
            return back()->with('error', $transaction->txn_no . ' was recorded by the procurement flow ('
                . $transaction->remarks . ') and can\'t be deleted here.');
        }

        DB::transaction(function () use ($transaction) {
            $transaction->inventoryItem?->increment('quantity', $transaction->quantity);
            $transaction->delete();
        });

        return back()->with('success', $transaction->txn_no . ' deleted and stock restored.');
    }

    public function printView()
    {
        $transactions = Transaction::with(['inventoryItem', 'department'])->latest()->get();
        return view('admin.prints.transaction-print', compact('transactions'));
    }

    public function export()
    {
        $transactions = Transaction::with(['inventoryItem', 'department', 'processor'])->latest()->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="transactions_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($transactions) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['TXN ID', 'Date', 'Item', 'Category', 'Quantity', 'Unit', 'Department', 'Recipient', 'Remarks', 'Processed By']);
            foreach ($transactions as $txn) {
                fputcsv($file, [
                    $txn->txn_no,
                    $txn->created_at->format('m/d/Y h:i A'),
                    $txn->inventoryItem->name     ?? '—',
                    $txn->inventoryItem->category ?? '—',
                    $txn->quantity,
                    $txn->inventoryItem->unit     ?? '—',
                    $txn->department->name        ?? '—',
                    $txn->recipient,
                    $txn->remarks                 ?? '—',
                    $txn->processor->name         ?? '—',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function liveData()
    {
        return response()->json([
            'total'        => Transaction::count(),
            'today'        => Transaction::whereDate('created_at', today())->count(),
            'total_issued' => Transaction::sum('quantity'),
        ]);
    }
}
