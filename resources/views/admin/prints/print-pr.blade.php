{{-- Purchase Request (Appendix 60). Needs $printPr and $items, the items submitted with it. --}}
@extends('admin.prints.form-layout')
@use('App\Support\PrintForm')
@php
    $rows  = PrintForm::rows(22);
    $used  = $items->sum(fn($item) => PrintForm::lines($item->item_description, 38));
    $prNo  = $items->count() > 1 ? $items->first()->pr_no . ' to ' . $items->last()->pr_no : $printPr->pr_no;
    $blank = max(0, 2 - intdiv(mb_strlen($printPr->purpose), 90));
@endphp
@section('title', $prNo . ' — Purchase Request')
@section('appendix', 'Appendix 60')
@section('sheet-class', $used > $rows ? 'long' : '')
@section('heading')<h1>PURCHASE REQUEST</h1>@endsection
@section('form')
    <div class="entity">
        <div class="field"><span>Entity Name:</span><b class="line">University of Antique - Tario-Lim Memorial Campus</b></div>
        <div class="field"><span>Fund Cluster:</span><b class="line"></b></div>
    </div>

    <div class="box pr-info">
        <div class="center"><b>Office/Section :</b><div class="line full">{{ $printPr->department?->name }}</div></div>
        <div>
            <div class="field"><span>PR No.:</span><b class="line">{{ $prNo }}</b></div>
            <div class="field"><b>Responsibility Center Code :</b><b class="line"></b></div>
        </div>
        <div><div class="field"><b>Date:</b><b class="line center">{{ $printPr->created_at->format('M d, Y') }}</b></div></div>
    </div>

    <div class="items">
        <table class="grid ruled">
            <colgroup><col style="width:12%"><col style="width:8%"><col style="width:46%"><col style="width:10%"><col style="width:11%"><col style="width:13%"></colgroup>
            <thead>
                <tr><th>Stock/ Property No.</th><th>Unit</th><th>Item Description</th><th>Quantity</th><th>Unit Cost</th><th>Total Cost</th></tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                <tr>
                    <td></td><td class="center">{{ $item->unit }}</td><td>{{ $item->item_description }}</td>
                    <td class="center">{{ $item->quantity_requested }}</td>
                    <td class="num">{{ PrintForm::money($item->unit_cost) }}</td>
                    <td class="num">{{ PrintForm::money($item->total_amount) }}</td>
                </tr>
                @endforeach
                @for($i = $used; $i < $rows; $i++)
                <tr><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                @endfor
                <tr class="total"><td></td><td></td><td></td><td></td><td></td><td class="num">{{ PrintForm::money($items->sum('total_amount')) }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="box purpose">
        <span>Purpose:</span>
        <div>
            <div class="line full">{{ $printPr->purpose }}</div>
            @for($i = 0; $i < $blank; $i++)<div class="line full"></div>@endfor
        </div>
    </div>

    <table class="box sign-table keep">
        <colgroup><col style="width:15%"><col style="width:37%"><col style="width:8%"><col style="width:40%"></colgroup>
        <tr><td></td><td>Requested by:</td><td></td><td>Approved by:</td></tr>
        <tr class="names">
            <td>Signature :<br>Printed Name :</td>
            <td>@include('partials.print-signature', ['name' => $printPr->requester_name])</td>
            <td></td>
            <td>@include('partials.print-signature', ['name' => $appSettings['campus_director']])</td>
        </tr>
        <tr><td>Designation :</td><td class="center">{{ $printPr->requester_title }}</td><td></td><td class="center">{{ $appSettings['campus_director_title'] }}</td></tr>
    </table>
@endsection
