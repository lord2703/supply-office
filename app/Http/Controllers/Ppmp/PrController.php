<?php

namespace App\Http\Controllers\Ppmp;

use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrController extends Controller
{
    public function index(Request $request)
    {
        // Handle print request
        $printPr = null;
        if ($request->print && $request->id) {
            $printPr = PurchaseRequest::with(['creator','approver'])->find($request->id);
        }

        $prs      = PurchaseRequest::with(['creator', 'approver'])->latest()->paginate(15);
        $totalPr  = PurchaseRequest::count();
        $pending  = PurchaseRequest::where('status', 'pending')->count();
        $approved = PurchaseRequest::where('status', 'approved')->count();
        $rejected = PurchaseRequest::where('status', 'rejected')->count();

        return view('ppmp.pr', compact('prs', 'totalPr', 'pending', 'approved', 'rejected', 'printPr'));
    }

    public function approve(PurchaseRequest $pr)
    {
        $pr->update([
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
        return back()->with('success', "PR-" . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . " approved.");
    }

    public function reject(PurchaseRequest $pr)
    {
        $pr->update(['status' => 'rejected']);
        return back()->with('success', "PR-" . str_pad($pr->id, 4, '0', STR_PAD_LEFT) . " rejected.");
    }

    public function generatePo(PurchaseRequest $pr)
    {
        if ($pr->status !== 'approved') {
            return back()->with('error', 'Only approved PRs can generate a Purchase Order.');
        }
        if ($pr->po_generated) {
            return back()->with('error', 'PO already generated for this PR.');
        }

        PurchaseOrder::create([
            'purchase_request_id' => $pr->id,
            'item_description'    => $pr->item_description,
            'category'            => $pr->category,
            'unit'                => $pr->unit,
            'quantity'            => $pr->quantity,
            'unit_cost'           => $pr->estimated_cost / max($pr->quantity, 1),
            'total_cost'          => $pr->estimated_cost,
            'status'              => 'pending',
            'created_by'          => Auth::id(),
        ]);

        $pr->update(['po_generated' => true, 'status' => 'processing']);
        return back()->with('success', 'Purchase Order generated successfully.');
    }

    public function printView(PurchaseRequest $pr)
    {
        return view('ppmp.pr-print', compact('pr'));
    }

    public function destroy(PurchaseRequest $pr)
    {
        $pr->delete();
        return back()->with('success', 'PR deleted successfully.');
    }
}