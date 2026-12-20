{{-- PPMP tab: the plans of the department, with the form of the one that is open. --}}
@use('App\Models\Ppmp')
@use('App\Models\PpmpItem')
<div class="ccis-card" style="margin-bottom:20px">
    <div class="ccis-card-header">
        <div class="ccis-card-title"><i class="fas fa-calendar-check"></i> Project Procurement Management Plan (PPMP)</div>
        <button type="button" class="ccis-btn ccis-btn-primary" onclick="openPpmpHead()">
            <i class="fas fa-plus"></i> New PPMP
        </button>
    </div>

    <div class="ppmp-note">
        Start here. The PPMP lists what your unit will buy for the year. Once the Supply Office approves it,
        submit Activity Designs and Purchase Requests that follow its schedule.
    </div>

    <div class="ccis-table-wrapper" style="overflow-x:auto">
        <table class="ccis-table">
            <thead>
                <tr><th>PPMP No.</th><th>Fiscal Year</th><th>Unit</th><th>Type</th><th>Items</th><th>Total Budget</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($ppmps as $plan)
                <tr class="{{ $plan->is($open) ? 'ppmp-row-open' : '' }}">
                    <td>No. {{ $plan->number }}</td>
                    <td>{{ $plan->fiscal_year }}</td>
                    <td>{{ $plan->end_user }}</td>
                    <td>{{ Ppmp::TYPES[$plan->type] }}</td>
                    <td>{{ $plan->items->count() }}</td>
                    <td>₱{{ number_format($plan->total_budget, 2) }}</td>
                    <td><span class="ppmp-status {{ $plan->status }}">{{ $plan->status_label }}</span></td>
                    <td>
                        <div class="ccis-row-actions">
                            <a href="{{ route('ccis.procurement.index', ['tab' => 'ppmp', 'ppmp' => $plan->id]) }}" class="icon-act" title="Open" aria-label="Open {{ $plan->ppmp_no }}"><i class="fas fa-eye"></i></a>
                            <a href="{{ route('ccis.ppmp.print', $plan) }}" target="_blank" class="icon-act" title="Print" aria-label="Print {{ $plan->ppmp_no }}"><i class="fas fa-print"></i></a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="ccis-empty-row"><i class="fas fa-calendar-check"></i> No PPMP yet. Click "New PPMP" to start one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($open)
<div class="ccis-card">
    <div class="ccis-card-header">
        <div class="ccis-card-title">
            {{ $open->ppmp_no }} <span class="ppmp-status {{ $open->status }}">{{ $open->status_label }}</span>
        </div>
        <div class="ppmp-bar">
            @if($open->isEditable())
            <button type="button" class="ccis-btn ccis-btn-primary" onclick="openPpmpItem(this)"
                    data-url="{{ route('ccis.ppmp.items.store', $open) }}"
                    data-last="{{ json_encode($open->items->last()?->only(['object_of_expenditure', 'project_type', 'mode_of_procurement', 'procurement_start', 'procurement_end', 'expected_delivery', 'source_of_funds', 'fund_code'])) }}">
                <i class="fas fa-plus"></i> Add Item
            </button>
            <button type="button" class="ccis-btn ccis-btn-ghost" onclick="openPpmpHead(this)"
                    data-url="{{ route('ccis.ppmp.update', $open) }}"
                    data-head="{{ json_encode($open->only(['fiscal_year', 'end_user', 'type', 'unit_head', 'unit_head_title'])) }}">
                <i class="fas fa-pen"></i> Edit Details
            </button>
            @if($open->status === 'draft')
            <form method="POST" action="{{ route('ccis.ppmp.destroy', $open) }}"
                  data-confirm="Delete {{ $open->ppmp_no }} and its items?" data-confirm-title="Delete Draft" data-confirm-ok="Delete" data-confirm-variant="danger">
                @csrf
                @method('DELETE')
                <button type="submit" class="ccis-btn ccis-btn-ghost"><i class="fas fa-trash"></i> Delete Draft</button>
            </form>
            @endif
            @endif
            <a href="{{ route('ccis.ppmp.print', $open) }}" target="_blank" class="ccis-btn ccis-btn-ghost"><i class="fas fa-print"></i> Print</a>
            @if($open->isEditable() && $open->items->isNotEmpty())
            <form method="POST" action="{{ route('ccis.ppmp.submit', $open) }}"
                  data-confirm="Submit {{ $open->ppmp_no }} to the Supply Office? You can't change it while it is being reviewed." data-confirm-title="Submit PPMP" data-confirm-ok="Submit" data-confirm-variant="success">
                @csrf
                <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-paper-plane"></i> Submit</button>
            </form>
            @endif
        </div>
    </div>

    @if($open->status === 'returned')
    <div class="ppmp-note returned"><strong>Returned by the Supply Office:</strong> {{ $open->review_remarks }}</div>
    @elseif($open->status === 'approved')
    <div class="ppmp-note">Approved{{ $open->reviewer ? ' by ' . $open->reviewer->name : '' }} on {{ $open->reviewed_at?->format('M d, Y') }}. To change it, click "New PPMP" to make the next number.</div>
    @endif

    <div class="ppmp-paper">
        @include('partials.ppmp-title', ['ppmp' => $open])
        @include('partials.ppmp-sheet', ['ppmp' => $open, 'editable' => $open->isEditable()])
    </div>
</div>
@endif

{{-- New PPMP, or the details of the open one --}}
@php $last = $ppmps->first(); @endphp
<div class="ccis-modal" id="ppmpHeadModal" style="display:none">
    <div class="ccis-modal-card">
        <div class="ccis-modal-header">
            <span><i class="fas fa-calendar-check"></i> <span id="ppmpHeadTitle">New PPMP</span></span>
            <button type="button" class="ccis-modal-close" onclick="closePpmpModal('ppmpHeadModal')" title="Close"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" id="ppmpHeadForm" action="{{ route('ccis.ppmp.store') }}" data-store="{{ route('ccis.ppmp.store') }}"
              data-new="{{ json_encode(['fiscal_year' => now()->year, 'type' => 'indicative', 'end_user' => $last->end_user ?? 'College of Computing and Information Sciences (CCIS)', 'unit_head' => $last ? $last->unit_head : 'HEAD UNIT', 'unit_head_title' => $last ? $last->unit_head_title : 'MAY LYNN M. FARREN']) }}">
            @csrf
            <input type="hidden" name="_method" value="PUT" disabled>
            <div class="ccis-modal-body">
                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="ppmpYear">Fiscal Year <span class="ccis-req">*</span></label>
                        <select name="fiscal_year" id="ppmpYear" required>
                            @for($year = now()->year - 1; $year <= now()->year + 2; $year++)
                            <option value="{{ $year }}">{{ $year }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="ccis-form-group">
                        <label for="ppmpType">Type <span class="ccis-req">*</span></label>
                        <select name="type" id="ppmpType" required>
                            <option value="indicative">Indicative (before the budget is approved)</option>
                            <option value="final">Final (after the budget is approved)</option>
                        </select>
                    </div>
                </div>
                <div class="ccis-form-group">
                    <label for="ppmpUnit">End-User or Implementing Unit <span class="ccis-req">*</span></label>
                    <input type="text" name="end_user" id="ppmpUnit" list="ppmpUnits" required maxlength="150" autocomplete="off">
                    <datalist id="ppmpUnits">
                        @foreach($ppmps->pluck('end_user')->push('College of Computing and Information Sciences (CCIS)', 'Extension Unit', 'Research Unit')->unique() as $unit)
                        <option value="{{ $unit }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="ppmpHead">Head of the Unit <span class="ccis-req">*</span></label>
                        <input type="text" name="unit_head" id="ppmpHead" required maxlength="100" autocomplete="off">
                    </div>
                    <div class="ccis-form-group">
                        <label for="ppmpHeadDesignation">Designation</label>
                        <input type="text" name="unit_head_title" id="ppmpHeadDesignation" maxlength="100" autocomplete="off" placeholder="e.g. Dean, CCIS">
                    </div>
                </div>
                <label id="ppmpCopy" style="display:flex;gap:8px;align-items:center">
                    <input type="checkbox" name="copy_items" value="1" checked> Copy the items of the last approved PPMP of this unit and year
                </label>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="closePpmpModal('ppmpHeadModal')">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-check"></i> Save</button>
            </div>
        </form>
    </div>
</div>

@if($open?->isEditable())
{{-- Add or edit an item --}}
<div class="ccis-modal" id="ppmpItemModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:780px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-box"></i> <span id="ppmpItemTitle">Add Item</span></span>
            <button type="button" class="ccis-modal-close" onclick="closePpmpModal('ppmpItemModal')" title="Close"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" id="ppmpItemForm" action="{{ route('ccis.ppmp.items.store', $open) }}">
            @csrf
            <input type="hidden" name="_method" value="PUT" disabled>
            <div class="ccis-modal-body">
                <div class="ppmp-fields">
                    <h4 class="full">What you will buy</h4>
                    <div class="ccis-form-group full">
                        <label for="ppmpItemName">Item Name <span class="ccis-req">*</span></label>
                        <input type="text" name="item_name" id="ppmpItemName" list="ppmpCatalog" required maxlength="255" autocomplete="off"
                               placeholder="Choose from the list, or type a new item with its generic specification">
                        <small>Choosing an item fills in the description, unit and unit cost.</small>
                    </div>
                    <div class="ccis-form-group">
                        <label for="ppmpQty">Quantity <span class="ccis-req">*</span></label>
                        <input type="number" name="quantity" id="ppmpQty" min="1" max="1000000" required>
                    </div>
                    <div class="ccis-form-group">
                        <label for="ppmpItemUnit">Unit <span class="ccis-req">*</span></label>
                        <input type="text" name="unit" id="ppmpItemUnit" required maxlength="50" autocomplete="off" placeholder="e.g. ream">
                    </div>
                    <div class="ccis-form-group">
                        <label for="ppmpCost">Unit Cost (₱) <span class="ccis-req">*</span></label>
                        <input type="number" name="unit_cost" id="ppmpCost" min="0.01" step="0.01" required>
                    </div>
                    <div class="full ppmp-sum">Estimated budget: ₱<output id="ppmpSum">0.00</output></div>
                    <div class="ccis-form-group full">
                        <label for="ppmpDescription">General Description and Objective <span class="ccis-req">*</span></label>
                        <textarea name="description" id="ppmpDescription" rows="2" required maxlength="1000" placeholder="What it is and what it is for"></textarea>
                    </div>
                    <div class="ccis-form-group half">
                        <label for="ppmpExpenditure">Object of Expenditure <span class="ccis-req">*</span></label>
                        <input type="text" name="object_of_expenditure" id="ppmpExpenditure" list="ppmpExpenditures" required maxlength="150" autocomplete="off">
                    </div>
                    <div class="ccis-form-group half">
                        <label for="ppmpProjectType">Type of Project <span class="ccis-req">*</span></label>
                        <select name="project_type" id="ppmpProjectType" required>
                            @foreach(PpmpItem::PROJECT_TYPES as $type)<option>{{ $type }}</option>@endforeach
                        </select>
                    </div>
                    <div class="ccis-form-group half">
                        <label for="ppmpMode">Recommended Mode of Procurement <span class="ccis-req">*</span></label>
                        <select name="mode_of_procurement" id="ppmpMode" required>
                            <option value="">Choose (RA No. 12009)...</option>
                            @foreach(PpmpItem::MODES as $mode)<option>{{ $mode }}</option>@endforeach
                        </select>
                    </div>
                    <div class="ccis-form-group half">
                        <label for="ppmpConference">Pre-Procurement Conference</label>
                        <input type="text" name="pre_procurement_conference" id="ppmpConference" class="ppmp-month" placeholder="MM/YYYY, blank if not applicable" maxlength="7" inputmode="numeric" autocomplete="off">
                    </div>

                    <h4 class="full">Projected timeline</h4>
                    <div class="ccis-form-group">
                        <label for="ppmpStart">Start <span class="ccis-req">*</span></label>
                        <input type="text" name="procurement_start" id="ppmpStart" class="ppmp-month" placeholder="MM/YYYY" maxlength="7" inputmode="numeric" required autocomplete="off">
                    </div>
                    <div class="ccis-form-group">
                        <label for="ppmpEnd">End <span class="ccis-req">*</span></label>
                        <input type="text" name="procurement_end" id="ppmpEnd" class="ppmp-month" placeholder="MM/YYYY" maxlength="7" inputmode="numeric" required autocomplete="off">
                    </div>
                    <div class="ccis-form-group">
                        <label for="ppmpDelivery">Expected Delivery <span class="ccis-req">*</span></label>
                        <input type="text" name="expected_delivery" id="ppmpDelivery" class="ppmp-month" list="ppmpAsNeeded" placeholder="MM/YYYY or As needed" maxlength="9" required autocomplete="off">
                    </div>

                    <h4 class="full">Funding and others</h4>
                    <div class="ccis-form-group half">
                        <label for="ppmpSource">Source of Funds <span class="ccis-req">*</span></label>
                        <input type="text" name="source_of_funds" id="ppmpSource" list="ppmpFunds" required maxlength="150" autocomplete="off">
                    </div>
                    <div class="ccis-form-group half">
                        <label for="ppmpCode">Code</label>
                        <input type="text" name="fund_code" id="ppmpCode" maxlength="50" autocomplete="off">
                    </div>
                    <div class="ccis-form-group half">
                        <label for="ppmpDocuments">Attached Supporting Documents</label>
                        <input type="text" name="supporting_documents" id="ppmpDocuments" maxlength="500" autocomplete="off" placeholder="e.g. Activity Design">
                    </div>
                    <div class="ccis-form-group half">
                        <label for="ppmpRemarks">Remarks</label>
                        <input type="text" name="remarks" id="ppmpRemarks" maxlength="500" autocomplete="off">
                    </div>
                </div>
                <datalist id="ppmpCatalog">@foreach($catalog as $item)<option value="{{ $item->name }}" data-unit="{{ $item->unit }}" data-cost="{{ $item->unit_price }}"></option>@endforeach</datalist>
                <datalist id="ppmpExpenditures">@foreach(PpmpItem::EXPENDITURES as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
                <datalist id="ppmpFunds">@foreach(PpmpItem::FUNDS as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
                <datalist id="ppmpAsNeeded"><option value="As needed"></option></datalist>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="closePpmpModal('ppmpItemModal')">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-check"></i> Save Item</button>
            </div>
        </form>
    </div>
</div>
@endif
