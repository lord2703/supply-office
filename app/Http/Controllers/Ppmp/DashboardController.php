<?php

namespace App\Http\Controllers\Ppmp;

use App\Http\Controllers\Controller;
use App\Models\Ppmp;
use App\Models\PurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $ppmps = Ppmp::latest()->paginate(15);

        $totalItems = Ppmp::count();
        $approved   = Ppmp::where('status', 'approved')->count();
        $pending    = Ppmp::where('status', 'pending')->count();
        $rejected   = Ppmp::where('status', 'rejected')->count();

        // Quarter summary
        $quarterSummary = [];
        foreach (['Q1','Q2','Q3','Q4'] as $q) {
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

        return back()->with('success', 'PPMP item added successfully.');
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
        return back()->with('success', 'PPMP item updated successfully.');
    }

    public function destroy(Ppmp $ppmp)
    {
        $ppmp->delete();
        return back()->with('success', 'PPMP item deleted.');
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
            return back()->with('error', 'Only approved PPMP items can generate a PR.');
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

        $ppmp->update([
            'pr_generated' => true,
            'status'       => 'processing',
        ]);

        return back()->with('success', "PR generated for '{$ppmp->item_description}'.");
    }
}