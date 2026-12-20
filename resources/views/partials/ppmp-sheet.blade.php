{{-- Table of the PPMP form. Needs $ppmp. Optional: $editable (shows the Edit and Remove buttons) and $rows (blank rows on paper). --}}
@php $editable ??= false; @endphp
<div class="ppmp-info">
    <b>Fiscal Year :</b><span>{{ $ppmp->fiscal_year }}</span>
    <b>End-User or Implementing Unit:</b><span>{{ $ppmp->end_user }}</span>
</div>

<div class="ppmp-scroll">
<table class="ppmp-table">
    <colgroup>
        <col style="width:9%"><col style="width:7%"><col style="width:5%">
        <col style="width:9%" class="entry"><col style="width:3%" class="entry"><col style="width:4%"><col style="width:5.25%">
        <col style="width:7%"><col style="width:6%"><col style="width:5.5%"><col style="width:5.5%"><col style="width:6.5%">
        <col style="width:7%" class="entry"><col style="width:3.5%"><col style="width:5.75%"><col style="width:6.5%"><col style="width:4.5%" class="entry">
        @if($editable)<col style="width:88px">@endif
    </colgroup>
    <thead>
        <tr>
            <th colspan="9">PROCUREMENT PROJECT DETAILS</th>
            <th colspan="3">PROJECTED TIMELINE (MM/YYYY)</th>
            <th colspan="3">FUNDING DETAILS</th>
            <th rowspan="3">ATTACHED SUPPORTING DOCUMENTS</th>
            <th rowspan="3">REMARKS</th>
            @if($editable)<th rowspan="3" class="ppmp-actions">Actions</th>@endif
        </tr>
        <tr>
            <th rowspan="2">General Description and Objective of the Project to be Procured</th>
            <th rowspan="2">Object of Expenditure</th>
            <th rowspan="2">Type of the Project to be Procured</th>
            <th colspan="4">Quantity and Size of the Project to be Procured</th>
            <th rowspan="2">Recommended Mode of Procurement</th>
            <th rowspan="2">Pre-Procurement Conference, if applicable</th>
            <th rowspan="2">Start of Procurement Activity</th>
            <th rowspan="2">End of Procurement Activity</th>
            <th rowspan="2">Expected Delivery/ Implementation Period</th>
            <th colspan="2">Source of Funds</th>
            <th rowspan="2">Estimated Budget / Authorized Budgetary Allocation (PhP)</th>
        </tr>
        <tr class="ppmp-columns">
            <th>Item Name</th><th>Qty</th><th>Unit</th><th>Unit Cost</th>
            <th>Source</th><th>Code</th>
        </tr>
    </thead>
    <tbody>
        @foreach($ppmp->items as $item)
        <tr>
            <td>{{ $item->description }}</td>
            <td>{{ $item->object_of_expenditure }}</td>
            <td class="center">{{ $item->project_type }}</td>
            <td>{{ $item->item_name }}</td>
            <td class="center">{{ number_format($item->quantity) }}</td>
            <td class="center">{{ $item->unit }}</td>
            <td class="num">{{ number_format($item->unit_cost, 2) }}</td>
            <td class="center">{{ $item->mode_of_procurement }}</td>
            <td class="center">{{ $item->pre_procurement_conference ?? 'N/A' }}</td>
            <td class="center">{{ $item->procurement_start }}</td>
            <td class="center">{{ $item->procurement_end }}</td>
            <td class="center">{{ $item->expected_delivery }}</td>
            <td>{{ $item->source_of_funds }}</td>
            <td class="center">{{ $item->fund_code }}</td>
            <td class="num">{{ number_format($item->budget, 2) }}</td>
            <td>{{ $item->supporting_documents }}</td>
            <td>{{ $item->remarks }}</td>
            @if($editable)
            <td class="ppmp-actions">
                <div>
                    <button type="button" class="icon-act" onclick="openPpmpItem(this)" title="Edit" aria-label="Edit {{ $item->item_name }}"
                            data-url="{{ route('ccis.ppmp.items.update', [$ppmp, $item]) }}"
                            data-item="{{ json_encode($item->only($item->getFillable())) }}"><i class="fas fa-pen"></i></button>
                    <form method="POST" action="{{ route('ccis.ppmp.items.destroy', [$ppmp, $item]) }}"
                          data-confirm="Remove “{{ $item->item_name }}” from this PPMP?" data-confirm-title="Remove Item" data-confirm-ok="Remove" data-confirm-variant="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="icon-act" title="Remove" aria-label="Remove {{ $item->item_name }}"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </td>
            @endif
        </tr>
        @endforeach
        @if($ppmp->items->isEmpty() && !isset($rows))
        <tr><td colspan="{{ $editable ? 18 : 17 }}" class="ppmp-empty">No items yet.@if($editable) Click <b>Add Item</b> to add the first one.@endif</td></tr>
        @endif
        @for($i = $ppmp->items->count(); $i < ($rows ?? 0); $i++)
        <tr class="blank">@for($cell = 0; $cell < 17; $cell++)<td></td>@endfor</tr>
        @endfor
        <tr class="ppmp-total">
            <td colspan="14">TOTAL BUDGET</td>
            <td class="num">{{ number_format($ppmp->total_budget, 2) }}</td>
            <td colspan="{{ $editable ? 3 : 2 }}"></td>
        </tr>
    </tbody>
</table>
</div>

<div class="ppmp-prepared">
    <div>Prepared by:</div>
    <div class="ppmp-head">{{ $ppmp->unit_head }}</div>
    <div>{{ $ppmp->unit_head_title ?: 'Head of Unit' }}</div>
</div>
