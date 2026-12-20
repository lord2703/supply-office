{{-- Requisition and Issue Slip (Appendix 63). Needs $printRis. --}}
@extends('admin.prints.form-layout')
@use('App\Support\PrintForm')
@php
    $rows      = PrintForm::rows(20);
    $used      = max(PrintForm::lines($printRis->inventoryItem?->name, 26), PrintForm::lines($printRis->remarks, 10));
    $issued    = $printRis->status === 'issued';
    $name      = $printRis->requester_name;
    $title     = $printRis->requester_title;

    // Signers: name, designation and date.
    $signers = [
        'Requested by:' => [$name ?: $printRis->requestedBy?->name, $title, $printRis->created_at],
        'Approved by:'  => [$appSettings['campus_director'], $appSettings['campus_director_title'], null],
        'Issued by:'    => [$appSettings['supply_custodian'], $appSettings['supply_custodian_title'], $printRis->issued_at],
        'Received by:'  => [$name, $title, $printRis->received_at],
    ];
@endphp
@section('title', $printRis->ris_no . ' — Requisition and Issue Slip')
@section('appendix', 'Appendix 63')
@section('sheet-class', $used > $rows ? 'long' : '')
@section('heading')<h1>REQUISITION AND ISSUE SLIP</h1>@endsection
@section('form')
    <div class="entity">
        <div class="field"><span>Entity Name :</span><b class="line">University of Antique - Tario-Lim Memorial Campus</b></div>
        <div class="field"><span>Fund Cluster :</span><b class="line"></b></div>
    </div>

    <div class="box split">
        <div>
            <div class="field"><span>Division :</span><b class="line"></b></div>
            <div class="field"><span>Office :</span><b class="line">{{ $printRis->department?->name }}</b></div>
        </div>
        <div>
            <div class="field"><span>Responsibility Center Code :</span><b class="line"></b></div>
            <div class="field"><span>RIS No. :</span><b class="line">{{ $printRis->ris_no }}</b></div>
        </div>
    </div>

    <div class="items">
        <table class="grid ruled">
            <colgroup><col style="width:9%"><col style="width:8%"><col style="width:32%"><col style="width:9%"><col style="width:9%"><col style="width:9%"><col style="width:9%"><col style="width:15%"></colgroup>
            <thead>
                <tr class="groups"><th colspan="4">Requisition</th><th colspan="2">Stock Available?</th><th colspan="2">Issue</th></tr>
                <tr class="plain-head"><th>Stock No.</th><th>Unit</th><th>Description</th><th>Quantity</th><th>Yes</th><th>No</th><th>Quantity</th><th>Remarks</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td></td><td class="center">{{ $printRis->inventoryItem?->unit }}</td><td>{{ $printRis->inventoryItem?->name }}</td>
                    <td class="center">{{ $printRis->quantity_requested }}</td>
                    <td class="center tick-mark">{{ $issued ? '✓' : '' }}</td><td></td>
                    <td class="center">{{ $printRis->quantity_issued }}</td><td>{{ $printRis->remarks }}</td>
                </tr>
                @for($i = $used; $i < $rows; $i++)
                <tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                @endfor
            </tbody>
        </table>
    </div>

    <div class="box purpose">
        <span>Purpose:</span>
        <div>
            <div class="line full"><b>{{ $printRis->purpose }}</b></div>
            @if(mb_strlen($printRis->purpose) < 90)<div class="line full"></div>@endif
        </div>
    </div>

    <table class="grid ris-sign keep">
        <colgroup><col style="width:16%"><col style="width:21%"><col style="width:21%"><col style="width:21%"><col style="width:21%"></colgroup>
        <tr><td></td>@foreach($signers as $label => $signer)<th>{{ $label }}</th>@endforeach</tr>
        <tr><td>Signature :</td>@foreach($signers as $signer)<td><div class="ink"></div></td>@endforeach</tr>
        <tr><td>Printed Name :</td>@foreach($signers as [$name])<td class="center"><b>{{ $name }}</b></td>@endforeach</tr>
        <tr><td>Designation :</td>@foreach($signers as [$name, $title])<td class="center">{{ $title }}</td>@endforeach</tr>
        <tr><td>Date :</td>@foreach($signers as [$name, $title, $date])<td class="center">{{ $date?->format('M d, Y') }}</td>@endforeach</tr>
    </table>
@endsection
