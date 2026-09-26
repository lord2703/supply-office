<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Iar;
use App\Models\Notification;
use Illuminate\Http\Request;

// IAR on the Supply Office side. The Supply Office delivers; CCIS inspects
// and accepts or rejects (Ccis\ProcurementController::acceptIar/rejectIar).
// When CCIS rejects, the Supply Office brings the correct item and marks it
// redelivered here, which sends the same IAR back to CCIS for inspection.
class IarController extends Controller
{
    public function index(Request $request)
    {
        $printIar = null;
        if ($request->print && $request->id) {
            $printIar = Iar::with(['purchaseOrder', 'inspector'])->find($request->id);
        }

        $iars          = Iar::with(['purchaseOrder', 'inspector'])->latest()->paginate(15);
        $totalIar      = Iar::count();
        $forInspection = Iar::where('status', 'for_inspection')->count();
        $accepted      = Iar::where('status', 'accepted')->count();
        $rejected      = Iar::where('status', 'rejected')->count();

        return view('admin.iar', compact('iars', 'totalIar', 'forInspection', 'accepted', 'rejected', 'printIar'));
    }

    public function printView(Iar $iar)
    {
        $iar->load(['purchaseOrder', 'inspector']);
        return view('admin.prints.print-iar', ['printIar' => $iar]);
    }

    // ── The correct item was brought to CCIS — back to inspection. ──
    public function redeliver(Request $request, Iar $iar)
    {
        if ($iar->status !== 'rejected') {
            return back()->with('error', 'Only a rejected delivery can be redelivered.');
        }

        $data = $request->validate([
            'redelivery_note' => 'nullable|string|max:500',
        ]);

        $iar->update([
            'status'            => 'for_inspection',
            'quantity_accepted' => null,
            'delivery_type'     => 'complete',
            'inspected_by'      => null,
            'inspected_at'      => null,
            'redelivery_count'  => $iar->redelivery_count + 1,
            'redelivered_at'    => now(),
            // rejection_reason is kept so both sides can see why it came back
        ]);

        if ($iar->created_by) {
            Notification::notifyUser(
                userId:  $iar->created_by,
                type:    'po_delivered',
                title:   'Item Redelivered — Please Inspect',
                message: 'The Supply Office redelivered "' . $iar->item_description . '" for ' . $iar->iar_no . '.'
                    . (!empty($data['redelivery_note']) ? ' Note: ' . $data['redelivery_note'] : '')
                    . ' Please inspect it again.',
                link:    '/ccis/procurement/inspections'
            );
        }

        return back()->with('success', $iar->iar_no . ' marked as redelivered — CCIS will inspect it again.');
    }
}
