<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Notification;
use App\Models\Ris;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// CCIS creates the Requisition/Issue Slip (Ccis\ProcurementController::storeRis
// and ::requestRisFromIar); the Supply Office issues (approves) or denies it here.
// The page itself is Admin\ProcurementController's Requisition tab.
class RisController extends Controller
{
    public function printView(Ris $ris)
    {
        $ris->load(['inventoryItem', 'department', 'requestedBy', 'issuedBy']);
        return view('admin.prints.print-ris', ['printRis' => $ris]);
    }

    // ── Issue — this IS the "approve" action for a RIS: Admin confirms
    // stock is available and releases it. ──
    public function issue(Request $request, Ris $ris)
    {
        if ($ris->status !== 'pending') {
            return back()->with('error', 'This requisition has already been processed.');
        }

        $data = $request->validate([
            'quantity_issued' => 'required|integer|min:1|max:' . $ris->quantity_requested,
            'remarks'         => 'nullable|string|max:1000',
        ]);

        // Locked and re-checked so a double submit can't deduct the stock twice.
        $error = DB::transaction(function () use ($ris, $data) {
            $ris  = Ris::lockForUpdate()->find($ris->id);
            if (!$ris || $ris->status !== 'pending') {
                return 'This requisition has already been processed.';
            }

            $item = InventoryItem::lockForUpdate()->find($ris->inventory_item_id);
            if (!$item) {
                return 'The requested item no longer exists in the inventory.';
            }
            if ($item->quantity < $data['quantity_issued']) {
                return "Insufficient stock. Available: {$item->quantity} {$item->unit}.";
            }

            $ris->update([
                'quantity_issued' => $data['quantity_issued'],
                'remarks'         => $data['remarks'] ?? $ris->remarks,
                'status'          => 'issued',
                'issued_by'       => Auth::id(),
                'issued_at'       => now(),
            ]);
            $item->decrement('quantity', $data['quantity_issued']);

            Transaction::create([
                'inventory_item_id' => $item->id,
                'department_id'     => $ris->department_id,
                'processed_by'      => Auth::id(),
                'quantity'          => $data['quantity_issued'],
                'recipient'         => $ris->requestedBy->name ?? 'Department',
                // Transaction::isFromProcurement() relies on this prefix.
                'remarks'           => $ris->ris_no . ' issued' . ($ris->itemRequest ? ' for ' . $ris->itemRequest->pr_no : ''),
                'type'              => 'stock_out',
            ]);

            // The department's own inventory ("My Inventory") is credited
            // when CCIS confirms receipt (Ccis\ProcurementController::confirmRisReceived).
            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        $ris->load('inventoryItem');
        $this->notifyRequester($ris, 'pr_approved', 'Requisition Issued — Please Confirm Receipt',
            $ris->ris_no . ': ' . $data['quantity_issued'] . ' ' . $ris->inventoryItem->unit . ' of "' . $ris->inventoryItem->name
            . '" issued to your department. Confirm once you have received it.');

        return back()->with('success', $ris->ris_no . ' issued and inventory updated.');
    }

    // ── Deny — this IS the "reject" action for a RIS. ──
    public function deny(Ris $ris)
    {
        if (!$this->transition($ris, ['pending'], ['status' => 'denied'])) {
            return back()->with('error', 'This requisition has already been processed.');
        }

        $this->notifyRequester($ris, 'pr_rejected', 'Requisition Denied',
            $ris->ris_no . ' for "' . ($ris->inventoryItem->name ?? 'an item') . '" was denied by the Supply Office.');

        return back()->with('success', $ris->ris_no . ' denied.');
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
