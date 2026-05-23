<?php

namespace App\Http\Controllers\Ppmp;

use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    // ── PPMP User Dashboard ───────────────────────────
    public function dashboard()
    {
        // PR stats
        $totalPr     = PurchaseRequest::count();
        $prPending   = PurchaseRequest::where('status', 'pending')->count();
        $prApproved  = PurchaseRequest::where('status', 'approved')->count();
        $prRejected  = PurchaseRequest::where('status', 'rejected')->count();

        // PO stats
        $totalPo     = PurchaseOrder::count();
        $poPending   = PurchaseOrder::where('status', 'pending')->count();
        $poDelivered = PurchaseOrder::where('status', 'delivered')->count();

        // Quarter monitoring of PRs
        $quarterSummary = [];
        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q) {
            $quarterSummary[$q] = [
                'count' => PurchaseRequest::where('quarter', $q)->count(),
                'cost'  => PurchaseRequest::where('quarter', $q)->sum('estimated_cost'),
            ];
        }

        // Recent PRs
        $recentPrs = PurchaseRequest::with('creator')->latest()->limit(5)->get();

        return view('ppmp.dashboard', compact(
            'totalPr', 'prPending', 'prApproved', 'prRejected',
            'totalPo', 'poPending', 'poDelivered',
            'quarterSummary', 'recentPrs'
        ));
    }

    // ── Procurement Plan (PPMP) List ──────────────────
    public function index()
    {
        $ppmps = Ppmp::latest()->paginate(15);

        $totalItems = Ppmp::count();
        $approved   = Ppmp::where('status', 'approved')->count();
        $pending    = Ppmp::where('status', 'pending')->count();
        $rejected   = Ppmp::where('status', 'rejected')->count();

        $quarterSummary = [];
        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q) {
            $quarterSummary[$q] = [
                'count' => Ppmp::where('quarter', $q)->count(),
                'cost'  => Ppmp::where('quarter', $q)->sum('estimated_cost'),
            ];
        }

        return view('ppmp.dashboard', compact(
            'ppmps', 'totalItems', 'approved',
            'pending', 'rejected', 'quarterSummary'
        ));
    }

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
        $data['status']     = 'pending';
        Ppmp::create($data);

        return back()->with('success', 'Procurement plan item added successfully.');
    }

    public function update(Request $request, Ppmp $ppmp)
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

        $ppmp->update($data);
        return back()->with('success', 'Procurement plan item updated successfully.');
    }

    public function destroy(Ppmp $ppmp)
    {
        $ppmp->delete();
        return back()->with('success', 'Procurement plan item deleted.');
    }

    public function approve(Ppmp $ppmp)
    {
        $ppmp->update([
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
        return back()->with('success', "'{$ppmp->item_description}' approved.");
    }

    public function reject(Ppmp $ppmp)
    {
        $ppmp->update(['status' => 'rejected']);
        return back()->with('success', "'{$ppmp->item_description}' rejected.");
    }

    public function generatePr(Ppmp $ppmp)
    {
        if ($ppmp->status !== 'approved') {
            return back()->with('error', 'Only approved items can generate a PR.');
        }

        if ($ppmp->pr_generated) {
            return back()->with('error', 'PR already generated for this item.');
        }

        PurchaseRequest::create([
            'ppmp_id'          => $ppmp->id,
            'item_description' => $ppmp->item_description,
            'category'         => $ppmp->category,
            'unit'             => $ppmp->unit,
            'quantity'         => $ppmp->quantity,
            'estimated_cost'   => $ppmp->estimated_cost,
            'quarter'          => $ppmp->quarter,
            'fiscal_year'      => $ppmp->fiscal_year,
            'status'           => 'pending',
            'created_by'       => Auth::id(),
        ]);

        $ppmp->update(['pr_generated' => true, 'status' => 'processing']);

        return back()->with('success', "PR generated for '{$ppmp->item_description}'.");
    }
}