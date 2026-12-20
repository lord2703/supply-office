<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Ppmp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Supply Office review of the PPMPs.
class PpmpController extends Controller
{
    // Gets the data for the PPMP tab: the list, and the one that is open.
    public static function listingData(Request $request): array
    {
        $ppmps = Ppmp::sent()->with(['items', 'reviewer'])
            ->orderByRaw("CASE status WHEN 'submitted' THEN 0 ELSE 1 END")->latest('id')->get();

        return [
            'ppmps' => $ppmps,
            'open'  => $ppmps->firstWhere('id', (int) $request->query('ppmp')) ?? $ppmps->first(),
        ];
    }

    // Approves a PPMP.
    public function approve(Ppmp $ppmp)
    {
        if (!$this->review($ppmp, 'approved')) {
            return back()->with('error', 'This PPMP is not waiting for review.');
        }
        $this->notify($ppmp, 'pr_approved', 'PPMP Approved',
            $ppmp->ppmp_no . ' was approved. You can now submit Purchase Requests that follow its schedule.');

        return $this->open($ppmp)->with('success', $ppmp->ppmp_no . ' approved.');
    }

    // Returns a PPMP to CCIS with what to correct.
    public function return(Request $request, Ppmp $ppmp)
    {
        $data = $request->validate(
            ['remarks' => 'required|string|min:5|max:1000'],
            ['remarks.required' => 'Please write what CCIS should correct.',
             'remarks.min'      => 'Please write what CCIS should correct (at least 5 characters).']
        );

        if (!$this->review($ppmp, 'returned', $data['remarks'])) {
            return back()->with('error', 'This PPMP is not waiting for review.');
        }
        $this->notify($ppmp, 'pr_rejected', 'PPMP Returned', $ppmp->ppmp_no . ' needs changes: ' . $data['remarks']);

        return $this->open($ppmp)->with('success', $ppmp->ppmp_no . ' returned to CCIS.');
    }

    // Shows the printable PPMP.
    public function printView(Ppmp $ppmp)
    {
        abort_if($ppmp->status === 'draft', 404);

        return view('admin.prints.print-ppmp', ['ppmp' => $ppmp->load('items')]);
    }

    // Saves the decision on a submitted PPMP.
    private function review(Ppmp $ppmp, string $status, ?string $remarks = null): bool
    {
        return $this->transition($ppmp, ['submitted'], [
            'status'         => $status,
            'review_remarks' => $remarks,
            'reviewed_by'    => Auth::id(),
            'reviewed_at'    => now(),
        ]);
    }

    // Goes back to the tab with this PPMP open.
    private function open(Ppmp $ppmp)
    {
        return redirect()->route('admin.procurement.index', ['tab' => 'ppmp', 'ppmp' => $ppmp->id]);
    }

    // Tells the CCIS user who made it.
    private function notify(Ppmp $ppmp, string $type, string $title, string $message): void
    {
        if ($ppmp->created_by) {
            Notification::notifyUser($ppmp->created_by, $type, $title, $message, '/ccis/procurement/ppmp?ppmp=' . $ppmp->id);
        }
    }
}
