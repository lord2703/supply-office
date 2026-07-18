<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrController extends Controller
{
    public function index(Request $request)
    {
        // Print-all: standalone print, no layout needed
        if ($request->print === 'all') {
            $prs = PurchaseRequest::with(['creator'])->latest()->get();
            return view('admin.pr-print-all', compact('prs'));
        }

        $prs      = PurchaseRequest::with(['creator'])->latest()->paginate(15);
        $items    = \App\Models\InventoryItem::orderBy('name')->get();
        $totalPr  = PurchaseRequest::count();
        $pending  = PurchaseRequest::where('status', 'pending')->count();
        $approved = PurchaseRequest::where('status', 'approved')->count();
        $rejected = PurchaseRequest::where('status', 'rejected')->count();

        $quarterSummary = [];
        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q) {
            $quarterSummary[$q] = [
                'count' => PurchaseRequest::where('quarter', $q)->count(),
                'cost'  => PurchaseRequest::where('quarter', $q)->sum('estimated_cost'),
            ];
        }

        return view('admin.pr', compact(
            'prs', 'items', 'totalPr', 'pending', 'approved', 'rejected',
            'quarterSummary'
        ));
    }

    // ── Create PR(s) — no approval needed ─────────────
    // PR is printed, signed by Finance Office + Campus Director,
    // then supplier is chosen (canvas/bidding) before creating a PO.
    // One PR row is still created per item (unchanged downstream PO/IAR
    // logic keeps working), but a single submission can now add several
    // items at once via the catalog search-and-click widget.
    public function store(Request $request)
    {
        $data = $request->validate([
            'items'                     => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity'          => 'required|integer|min:1',
            'items.*.unit_cost'         => 'required|numeric|min:0',

            'quarter'          => 'required|in:Q1,Q2,Q3,Q4',
            'fiscal_year'      => 'required|integer|min:2020',
            'remarks'          => 'nullable|string',
        ]);

        foreach ($data['items'] as $line) {
            $item = \App\Models\InventoryItem::findOrFail($line['inventory_item_id']);

            PurchaseRequest::create([
                'item_description' => $item->name,
                'category'         => $item->category,
                'unit'             => $item->unit,
                'quantity'         => $line['quantity'],
                'estimated_cost'   => $line['unit_cost'] * $line['quantity'],
                'quarter'          => $data['quarter'],
                'fiscal_year'      => $data['fiscal_year'],
                'remarks'          => $data['remarks'] ?? null,
                'created_by'       => Auth::id(),
                'status'           => 'approved', // Auto-approved — no separate sign-off needed
            ]);
        }

        $count = count($data['items']);
        return back()->with('success', $count > 1
            ? "{$count} Purchase Requests created."
            : 'Purchase Request created.');
    }

    // ── Live data for stat cards ──────────────────────
    public function liveData()
    {
        return response()->json([
            'total'   => PurchaseRequest::count(),
            'pending' => PurchaseRequest::where('status', 'pending')->count(),
            'approved'=> PurchaseRequest::where('status', 'approved')->count(),
            'rejected'=> PurchaseRequest::where('status', 'rejected')->count(),
        ]);
    }

    // ── Print single PR ───────────────────────────────
    public function printView(PurchaseRequest $pr)
    {
        return view('admin.prints.print-pr', compact('pr'));
    }

    // ── Delete PR ─────────────────────────────────────
    public function destroy(PurchaseRequest $pr)
    {
        $pr->delete();
        return back()->with('success', 'PR-' . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . ' deleted.');
    }
}