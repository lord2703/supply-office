<?php
// app/Http/Controllers/Admin/TransactionController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\InventoryItem;
use App\Models\Department;
use App\Models\Ppmp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index()
    {
        $transactions = Transaction::with(['inventoryItem', 'department', 'ppmp'])
                        ->latest()->paginate(15);
        $items        = InventoryItem::where('quantity', '>', 0)->get();
        $departments  = Department::orderBy('name')->get();
        $approvedPpmps = Ppmp::where('status', 'approved')->orderBy('item_description')->get();

        return view('admin.transactions', compact('transactions', 'items', 'departments', 'approvedPpmps'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'department_id'     => 'required|exists:departments,id',
            'ppmp_id'           => 'required|exists:ppmps,id',
            'quantity'          => 'required|integer|min:1',
            'recipient'         => 'required|string|max:255',
            'remarks'           => 'nullable|string|max:500',
        ]);

        // Validate PPMP is approved
        $ppmp = Ppmp::findOrFail($data['ppmp_id']);
        if ($ppmp->status !== 'approved') {
            return back()->withErrors([
                'ppmp_id' => "PPMP \"{$ppmp->item_description}\" is not approved. Only approved PPMPs can authorize a transaction."
            ])->withInput();
        }

        $item = InventoryItem::findOrFail($data['inventory_item_id']);

        // Validate sufficient stock
        if ($item->quantity < $data['quantity']) {
            return back()->withErrors([
                'quantity' => "Insufficient stock. Available: {$item->quantity} {$item->unit}."
            ])->withInput();
        }

        DB::transaction(function () use ($data, $item) {
            $item->decrement('quantity', $data['quantity']);

            Transaction::create([
                ...$data,
                'processed_by' => Auth::id(),
                'type'         => 'stock_out',
            ]);
        });

        return back()->with('success', 'Transaction recorded successfully.');
    }

    public function destroy(Transaction $txn)
    {
        $txn->inventoryItem->increment('quantity', $txn->quantity);
        $txn->delete();
        return back()->with('success', 'Transaction deleted and stock restored.');
    }

    public function printView()
    {
        $transactions = Transaction::with(['inventoryItem', 'department', 'ppmp'])->latest()->get();
        return view('admin.transaction-print', compact('transactions'));
    }

    public function export()
    {
        $transactions = Transaction::with(['inventoryItem', 'department', 'ppmp'])->latest()->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="transactions_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($transactions) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['TXN ID', 'Date', 'Item', 'Quantity', 'Unit', 'Department', 'Recipient', 'PPMP', 'Remarks']);
            foreach ($transactions as $txn) {
                fputcsv($file, [
                    'TXN-' . str_pad($txn->id, 3, '0', STR_PAD_LEFT),
                    $txn->created_at->format('m/d/Y'),
                    $txn->inventoryItem->name ?? '—',
                    $txn->quantity,
                    $txn->inventoryItem->unit ?? '—',
                    $txn->department->name ?? '—',
                    $txn->recipient,
                    $txn->ppmp->item_description ?? '—',
                    $txn->remarks ?? '—',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}