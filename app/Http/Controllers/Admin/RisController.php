<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Ris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Per the client: Procurement belongs to CCIS end-to-end, same as PPMP.
// CCIS creates the Requisition/Issue Slip (Ccis\ProcurementController::storeRis);
// Admin/Supply Office only views, issues (approves), or denies (rejects) it here.
class RisController extends Controller
{
    public function index(Request $request)
    {
        $printRis = null;
        if ($request->print && $request->id) {
            $printRis = Ris::with(['inventoryItem','department','requestedBy','issuedBy'])->find($request->id);
        }

        $ris      = Ris::with(['inventoryItem', 'department', 'requestedBy'])->latest()->paginate(15);
        $totalRis = Ris::count();
        $pending  = Ris::where('status', 'pending')->count();
        $issued   = Ris::where('status', 'issued')->count();
        $denied   = Ris::where('status', 'denied')->count();

        return view('admin.ris', compact(
            'ris', 'totalRis', 'pending', 'issued', 'denied', 'printRis'
        ));
    }

    public function printView(Ris $ris)
    {
        $ris->load(['inventoryItem', 'department', 'requestedBy', 'issuedBy']);
        return view('admin.prints.print-ris', ['printRis' => $ris]);
    }

    // ── Issue — this IS the "approve" action for a RIS: Admin confirms
    // stock is available and releases it. ──
    public function issue(Request $request, Ris $ris)
    {
        // Guard against a double submit deducting the stock twice.
        if ($ris->status !== 'pending') {
            return back()->with('error', 'This requisition has already been processed.');
        }

        $data = $request->validate([
            'quantity_issued' => 'required|integer|min:1|max:' . $ris->quantity_requested,
            'remarks'         => 'nullable|string',
        ]);

        $item = $ris->inventoryItem;
        if ($item->quantity < $data['quantity_issued']) {
            return back()->with('error', "Insufficient stock. Available: {$item->quantity} {$item->unit}.");
        }

        DB::transaction(function () use ($ris, $data, $item) {
            $ris->update([
                'quantity_issued' => $data['quantity_issued'],
                'remarks'         => $data['remarks'] ?? $ris->remarks,
                'status'          => 'issued',
                'issued_by'       => Auth::id(),
                'issued_at'       => now(),
            ]);
            $item->decrement('quantity', $data['quantity_issued']);

            \App\Models\Transaction::create([
                'inventory_item_id' => $item->id,
                'department_id'     => $ris->department_id,
                'processed_by'      => Auth::id(),
                'quantity'          => $data['quantity_issued'],
                'recipient'         => $ris->requestedBy->name ?? 'Department',
                'remarks'           => $ris->ris_no . ' issued' . ($ris->itemRequest ? ' for ' . $ris->itemRequest->pr_no : ''),
                'type'              => 'stock_out',
            ]);

            // The department's own inventory ("My Inventory") is credited
            // when CCIS confirms receipt (Ccis\ProcurementController::confirmRisReceived).
        });

        $this->notifyRequester($ris, 'pr_approved', 'Requisition Issued — Please Confirm Receipt',
            $this->risNo($ris) . ': ' . $data['quantity_issued'] . ' ' . $item->unit . ' of "' . $item->name . '" issued to your department. '
            . 'Confirm once you have received it.');

        return back()->with('success', 'Items issued and inventory updated.');
    }

    // ── Deny — this IS the "reject" action for a RIS. ──
    public function deny(Ris $ris)
    {
        if ($ris->status !== 'pending') {
            return back()->with('error', 'This requisition has already been processed.');
        }

        $ris->update(['status' => 'denied']);

        $this->notifyRequester($ris, 'pr_rejected', 'Requisition Denied',
            $this->risNo($ris) . ' for "' . ($ris->inventoryItem->name ?? 'an item') . '" was denied by the Supply Office.');

        return back()->with('success', 'Requisition denied.');
    }

    private function risNo(Ris $ris): string
    {
        return 'RIS-' . str_pad($ris->id, 4, '0', STR_PAD_LEFT);
    }

    private function notifyRequester(Ris $ris, string $type, string $title, string $message): void
    {
        if (!$ris->requested_by) {
            return;
        }

        Notification::notifyUser(
            userId:  $ris->requested_by,
            type:    $type,
            title:   $title,
            message: $message,
            link:    '/ccis/procurement/requisitions'
        );
    }

}