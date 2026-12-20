<?php

namespace App\Http\Controllers\Ccis;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\Notification;
use App\Models\Ppmp;
use App\Models\PpmpItem;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// CCIS Project Procurement Management Plans (PPMP).
class PpmpController extends Controller
{
    // Gets the data for the PPMP tab: the list, and the one that is open.
    public static function listingData(Request $request): array
    {
        $ppmps = Ppmp::where('department_id', Department::ccisId())->with(['items', 'reviewer'])->latest('id')->get();
        $open  = $ppmps->firstWhere('id', (int) $request->query('ppmp')) ?? $ppmps->first();

        return [
            'ppmps'   => $ppmps,
            'open'    => $open,
            'catalog' => $open?->isEditable() ? InventoryItem::orderBy('name')->get(['name', 'unit', 'unit_price']) : collect(),
        ];
    }

    // Starts a PPMP. It can copy the items of the one before it.
    public function store(Request $request)
    {
        $data = $request->validate($this->headRules() + [
            'fiscal_year' => 'required|integer|min:' . (now()->year - 1) . '|max:' . (now()->year + 2),
            'end_user'    => 'required|string|max:150',
            'copy_items'  => 'nullable|boolean',
        ]);

        $ppmp = DB::transaction(function () use ($data) {
            $last = Ppmp::ofUnit(Department::ccisId(), $data['fiscal_year'], $data['end_user'])
                ->lockForUpdate()->latest('number')->first();
            if ($last && $last->status !== 'approved') {
                return $last->ppmp_no . ' is not approved yet. Change that one instead of starting a new one.';
            }

            $ppmp = Ppmp::create([
                'department_id' => Department::ccisId(),
                'created_by'    => Auth::id(),
                'number'        => ($last->number ?? 0) + 1,
                'status'        => 'draft',
            ] + $data);

            if ($last && !empty($data['copy_items'])) {
                $ppmp->items()->createMany($last->items->map(fn(PpmpItem $item) => $item->only($item->getFillable())));
            }

            return $ppmp;
        });

        if (is_string($ppmp)) {
            return back()->withErrors(['fiscal_year' => $ppmp])->withInput();
        }

        return $this->open($ppmp)->with('success', $ppmp->ppmp_no . ' started. Add its items, then submit it.');
    }

    // Changes the type and unit head.
    public function update(Request $request, Ppmp $ppmp)
    {
        if ($refused = $this->refuse($ppmp)) {
            return $refused;
        }
        $ppmp->update($request->validate($this->headRules()));

        return $this->open($ppmp)->with('success', $ppmp->ppmp_no . ' updated.');
    }

    // Deletes a PPMP that was never submitted.
    public function destroy(Ppmp $ppmp)
    {
        $this->authorizeOwn($ppmp);
        if ($ppmp->status !== 'draft') {
            return back()->with('error', 'Only a draft can be deleted.');
        }
        $ppmp->delete();

        return redirect()->route('ccis.procurement.index', 'ppmp')->with('success', $ppmp->ppmp_no . ' deleted.');
    }

    // Adds an item.
    public function storeItem(Request $request, Ppmp $ppmp)
    {
        if ($refused = $this->refuse($ppmp)) {
            return $refused;
        }
        $item = $ppmp->items()->create($this->itemData($request));

        return $this->open($ppmp)->with('success', '"' . $item->item_name . '" added to ' . $ppmp->ppmp_no . '.');
    }

    // Changes an item.
    public function updateItem(Request $request, Ppmp $ppmp, PpmpItem $item)
    {
        if ($refused = $this->refuse($ppmp)) {
            return $refused;
        }
        $item->update($this->itemData($request));

        return $this->open($ppmp)->with('success', '"' . $item->item_name . '" updated.');
    }

    // Removes an item.
    public function destroyItem(Ppmp $ppmp, PpmpItem $item)
    {
        if ($refused = $this->refuse($ppmp)) {
            return $refused;
        }
        $item->delete();

        return $this->open($ppmp)->with('success', '"' . $item->item_name . '" removed.');
    }

    // Sends the PPMP to the Supply Office.
    public function submit(Ppmp $ppmp)
    {
        $this->authorizeOwn($ppmp);
        if (!$ppmp->items()->exists()) {
            return back()->with('error', 'Add at least one item before submitting.');
        }
        if (!$this->transition($ppmp, Ppmp::EDITABLE, ['status' => 'submitted', 'submitted_at' => now(), 'review_remarks' => null])) {
            return back()->with('error', 'This PPMP was already submitted.');
        }

        Notification::notifyAdmins(
            'pr_submitted',
            'New PPMP',
            Auth::user()->name . ' submitted ' . $ppmp->ppmp_no . ' of ' . $ppmp->end_user . ' for review.',
            '/admin/procurement/ppmp?ppmp=' . $ppmp->id
        );

        return $this->open($ppmp)->with('success', $ppmp->ppmp_no . ' submitted for Supply Office review.');
    }

    // Shows the printable PPMP.
    public function printView(Ppmp $ppmp)
    {
        $this->authorizeOwn($ppmp);

        return view('admin.prints.print-ppmp', ['ppmp' => $ppmp->load('items')]);
    }

    // Goes back to the tab with this PPMP open.
    private function open(Ppmp $ppmp)
    {
        return redirect()->route('ccis.procurement.index', ['tab' => 'ppmp', 'ppmp' => $ppmp->id]);
    }

    // Stops users of other departments.
    private function authorizeOwn(Ppmp $ppmp): void
    {
        abort_if((int) $ppmp->department_id !== Department::ccisId(), 403);
    }

    // Refuses a change to a PPMP that is being reviewed or is approved.
    private function refuse(Ppmp $ppmp)
    {
        $this->authorizeOwn($ppmp);

        return $ppmp->isEditable() ? null
            : back()->with('error', $ppmp->ppmp_no . ' was already submitted and can no longer be changed.');
    }

    // Rules of the fields above the table.
    private function headRules(): array
    {
        return [
            'type'            => ['required', Rule::in(array_keys(Ppmp::TYPES))],
            'unit_head'       => 'required|string|max:100',
            'unit_head_title' => 'nullable|string|max:100',
        ];
    }

    // Checks the fields of an item.
    private function itemData(Request $request): array
    {
        $month = 'regex:/^(0[1-9]|1[0-2])\/20\d{2}$/';

        $data = $request->validate([
            'item_name'                  => 'required|string|max:255',
            'quantity'                   => 'required|integer|min:1|max:1000000',
            'unit'                       => 'required|string|max:50',
            'unit_cost'                  => 'required|numeric|min:0.01|max:999999999',
            'description'                => 'required|string|max:1000',
            'object_of_expenditure'      => 'required|string|max:150',
            'project_type'               => ['required', Rule::in(PpmpItem::PROJECT_TYPES)],
            'mode_of_procurement'        => ['required', Rule::in(PpmpItem::MODES)],
            'pre_procurement_conference' => ['nullable', $month],
            'procurement_start'          => ['required', $month],
            'procurement_end'            => ['required', $month, $this->notBeforeStart($request)],
            'expected_delivery'          => ['required', 'regex:/^((0[1-9]|1[0-2])\/20\d{2}|as needed)$/i'],
            'source_of_funds'            => 'required|string|max:150',
            'fund_code'                  => 'nullable|string|max:50',
            'supporting_documents'       => 'nullable|string|max:500',
            'remarks'                    => 'nullable|string|max:500',
        ], [
            'pre_procurement_conference.regex' => 'Write the pre-procurement conference as MM/YYYY, e.g. 01/2026, or leave it blank.',
            'procurement_start.regex'          => 'Write the start as MM/YYYY, e.g. 01/2026.',
            'procurement_end.regex'            => 'Write the end as MM/YYYY, e.g. 03/2026.',
            'expected_delivery.regex'          => 'Write the delivery as MM/YYYY, e.g. 04/2026, or "As needed".',
        ]);

        return $data + ['inventory_item_id' => InventoryItem::where('name', $data['item_name'])->value('id')];
    }

    // Checks that the end month is not before the start month.
    private function notBeforeStart(Request $request): Closure
    {
        $sortable = fn($month) => implode('', array_reverse(explode('/', (string) $month)));

        return function (string $field, mixed $value, Closure $fail) use ($request, $sortable) {
            if ($sortable($value) < $sortable($request->input('procurement_start'))) {
                $fail('The end of the procurement can\'t be before its start.');
            }
        };
    }
}
