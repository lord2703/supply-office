{{-- Inspection and Acceptance Report (Appendix 62). Needs $printIar. --}}
@extends('admin.prints.form-layout')
@use('App\Support\PrintForm')
@php
    $rows     = PrintForm::rows(22);
    $used     = PrintForm::lines($printIar->item_description, 46);
    $po       = $printIar->purchaseOrder;
    $accepted = $printIar->isAccepted();
    $partial  = $printIar->status === 'partial';
@endphp
@section('title', $printIar->iar_no . ' — Inspection and Acceptance Report')
@section('appendix', 'Appendix 62')
@section('heading')<h1>INSPECTION AND ACCEPTANCE REPORT</h1>@endsection
@section('form')
    <div class="entity">
        <div class="field"><span>Entity Name :</span><b class="line">University of Antique - Tario-Lim Memorial Campus</b></div>
        <div class="field"><span>Fund Cluster :</span><b class="line"></b></div>
    </div>

    <div class="box split iar-top">
        <div>
            <div class="field"><span>Supplier :</span><b class="line"></b></div>
            <div class="field"><span>PO No./Date :</span><b class="line">{{ $po ? $po->po_no . ' / ' . $po->created_at->format('F d, Y') : '' }}</b></div>
            <div class="field"><span>Requisitioning Office/Dept. :</span><b class="line">{{ $po?->itemRequest?->department?->name }}</b></div>
            <div class="field"><span>Responsibility Center Code :</span><b class="line"></b></div>
        </div>
        <div>
            <div class="field"><span>IAR No. :</span><b class="line">{{ $printIar->iar_no }}</b></div>
            <div class="field"><span>Date :</span><b class="line">{{ $printIar->created_at->format('M d, Y') }}</b></div>
            <div class="field"><span>Invoice No. :</span><b class="line"></b></div>
            <div class="field"><span>Date :</span><b class="line"></b></div>
        </div>
    </div>

    <div class="items">
        <table class="grid ruled italic-head">
            <colgroup><col style="width:15%"><col style="width:53%"><col style="width:13%"><col style="width:19%"></colgroup>
            <thead>
                <tr><th>Stock/ Property No.</th><th>Description</th><th>Unit</th><th>Quantity</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td></td><td>{{ $printIar->item_description }}</td><td class="center">{{ $po?->unit }}</td>
                    <td class="center"><b>{{ $printIar->quantity_delivered }}</b></td>
                </tr>
                @for($i = $used; $i < $rows; $i++)
                <tr><td></td><td></td><td></td><td></td></tr>
                @endfor
            </tbody>
        </table>
    </div>

    <table class="box halves keep">
        <tr><th>INSPECTION</th><th>ACCEPTANCE</th></tr>
        <tr>
            <td>
                <div class="field"><b>Date Inspected :</b><b class="line">{{ $printIar->inspected_at?->format('F d, Y') }}</b></div>
                <div class="tick"><span class="tick-box">{{ $accepted ? '✓' : '' }}</span><span>Inspected, verified and found in order as to quantity and specifications</span></div>
                <div class="push">
                    @include('partials.print-signature', ['name' => null])
                    <div class="center">Inspection Officer/Inspection Committee</div>
                </div>
            </td>
            <td>
                <div class="field"><b>Date Received :</b><b class="line">{{ ($printIar->redelivered_at ?? $po?->delivered_at)?->format('F d, Y') }}</b></div>
                <div class="tick"><span class="tick-box">{{ $accepted && !$partial ? '✓' : '' }}</span><span>Complete</span></div>
                <div class="tick"><span class="tick-box">{{ $partial ? '✓' : '' }}</span><span>Partial (pls. specify quantity) @if($partial)<b><u>{{ $printIar->quantity_accepted }} {{ $po?->unit }}</u></b>@endif</span></div>
                <div class="push">
                    @include('partials.print-signature', ['name' => $appSettings['supply_custodian']])
                    <div class="center">Supply and/or Property Custodian</div>
                </div>
            </td>
        </tr>
    </table>
@endsection
