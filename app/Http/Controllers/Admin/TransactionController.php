<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\Setting;
use App\Models\Transaction;
use App\Support\CsvExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Stock-out transactions.
class TransactionController extends Controller
{
    // Shows the transactions page.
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

    // Records a stock-out.
    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity'          => 'required|integer|min:1',
            'recipient'         => 'required|string|max:255',
            'remarks'           => 'nullable|string|max:500',
        ]);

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

    // Deletes a transaction and puts the stock back.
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

    // Shows the printable transaction report.
    public function printView()
    {
        $transactions = Transaction::with(['inventoryItem', 'department'])->latest()->get();
        return view('admin.prints.transaction-print', compact('transactions'));
    }

    // Downloads the transactions as a CSV file.
    public function export()
    {
        $transactions = Transaction::with(['inventoryItem', 'department', 'processor'])->latest()->get();

        return CsvExport::download('transactions_',
            ['TXN ID', 'Date', 'Item', 'Category', 'Quantity', 'Unit', 'Department', 'Recipient', 'Remarks', 'Processed By'],
            $transactions->map(fn($txn) => [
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
            ]));
    }

    // Returns the transaction counts for live updates.
    public function liveData()
    {
        return response()->json([
            'total'        => Transaction::count(),
            'today'        => Transaction::whereDate('created_at', today())->count(),
            'total_issued' => Transaction::sum('quantity'),
        ]);
    }
}
