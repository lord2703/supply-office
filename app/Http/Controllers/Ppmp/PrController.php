<?php

namespace App\Http\Controllers\Ppmp;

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
            return view('ppmp.pr-print-all', compact('prs'));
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

        return view('ppmp.pr', compact(
            'prs', 'items', 'totalPr', 'pending', 'approved', 'rejected',
            'quarterSummary'
        ));
    }

    // ── Create PR — no admin approval needed ──────────
    // PR is printed, signed by Finance Office + Campus Director,
    // then supplier is chosen (canvas/bidding) before creating a PO.
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_description' => 'required|string|max:255',
            'category'         => 'required|string',
            'unit'             => 'required|string',
            'quantity'         => 'required|integer|min:1',
            'estimated_cost'   => 'required|numeric|min:0',
            'quarter'          => 'required|in:Q1,Q2,Q3,Q4',
            'fiscal_year'      => 'required|integer|min:2020',
            'remarks'          => 'nullable|string',
        ]);

        $data['created_by'] = Auth::id();
        $data['status']     = 'approved'; // Auto-approved — no admin sign-off needed

        PurchaseRequest::create($data);

        return back()->with('success', 'Purchase Request created. Please print and have it signed by the Finance Office and Campus Director.');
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
        return view('ppmp.print-pr', compact('pr'));
    }

    // ── Delete PR ─────────────────────────────────────
    public function destroy(PurchaseRequest $pr)
    {
        $pr->delete();
        return back()->with('success', 'PR-' . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . ' deleted.');
    }
}