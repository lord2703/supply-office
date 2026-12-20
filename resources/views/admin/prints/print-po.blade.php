{{-- Purchase Order (Appendix 61). Needs $printPo. --}}
@extends('admin.prints.form-layout')
@use('App\Support\PrintForm')
@php
    $rows = PrintForm::rows(12);
    $used = PrintForm::lines($printPo->item_description, 30);
@endphp
@section('title', $printPo->po_no . ' — Purchase Order')
@section('appendix', 'Appendix 61')
@section('sheet-class', $used > $rows ? 'long' : '')
@section('heading')
    <h1>PURCHASE ORDER</h1>
    <div class="entity-line">UNIVERSITY OF ANTIQUE - TARIO-LIM MEMORIAL CAMPUS</div>
    <div><b>Entity Name</b></div>
@endsection
@section('form')
    <div class="box split">
        <div>
            <div class="field"><span>Supplier :</span><b class="line"></b></div>
            <div class="field"><span>Address :</span><b class="line"></b></div>
            <div class="field"><span>TIN :</span><b class="line"></b></div>
        </div>
        <div>
            <div class="field"><span>P.O. No. :</span><b class="line">{{ $printPo->po_no }}</b></div>
            <div class="field"><span>Date :</span><b class="line">{{ $printPo->created_at->format('F d, Y') }}</b></div>
            <div class="field"><span>Mode of Procurement :</span><b class="line">{{ $printPo->itemRequest?->activity?->mode_of_procurement }}</b></div>
        </div>
    </div>

    <div class="box letter">
        <p>Gentlemen:</p>
        <p class="indent">Please furnish this Office the following articles subject to the terms and conditions contained herein:</p>
    </div>

    <div class="box split">
        <div>
            <div class="field"><span>Place of Delivery :</span><b class="line">UA - TLMC</b></div>
            <div class="field"><span>Date of Delivery :</span><b class="line">{{ $printPo->delivered_at?->format('F d, Y') }}</b></div>
        </div>
        <div>
            <div class="field"><span>Delivery Term :</span><b class="line">{{ $printPo->delivery_terms ?: 'FOB' }}</b></div>
            <div class="field"><span>Payment Term :</span><b class="line"></b></div>
        </div>
    </div>

    <div class="items">
        <table class="grid">
            <colgroup><col style="width:13%"><col style="width:10%"><col style="width:36%"><col style="width:10%"><col style="width:14%"><col style="width:17%"></colgroup>
            <thead>
                <tr><th>Stock/ Property No.</th><th>Unit</th><th>Description</th><th>Quantity</th><th>Unit Cost</th><th>Amount</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td></td><td class="center">{{ $printPo->unit }}</td><td>{{ $printPo->item_description }}</td>
                    <td class="center">{{ $printPo->quantity }}</td>
                    <td class="num">{{ PrintForm::money($printPo->unit_cost) }}</td>
                    <td class="num">{{ PrintForm::money($printPo->total_cost) }}</td>
                </tr>
                @for($i = $used; $i < $rows; $i++)
                <tr><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                @endfor
            </tbody>
        </table>
    </div>

    <div class="box words">
        <div><b>(Total Amount in Words)</b> {{ PrintForm::inWords($printPo->total_cost) }}</div>
        <b>{{ PrintForm::money($printPo->total_cost) }}</b>
    </div>

    <div class="box keep">
        <p class="indent penalty">In case of failure to make the full delivery within the time specified above, a penalty of one-tenth (1/10) of one percent for every day of delay shall be imposed on the undelivered item/s.</p>
        <div class="po-sign">
            <div>
                <p class="indent">Conforme:</p>
                @include('partials.print-signature', ['name' => null])
                <div class="center">Signature over Printed Name of Supplier</div>
                <div class="signer-name second"></div>
                <div class="center">Date</div>
            </div>
            <div>
                <p>Very truly yours,</p>
                @include('partials.print-signature', ['name' => $appSettings['campus_director']])
                <div class="center">Signature over Printed Name of Authorized Official</div>
                <div class="signer-name second plain">{{ $appSettings['campus_director_title'] }}</div>
                <div class="center">Designation</div>
            </div>
        </div>
    </div>

    <div class="box split funds keep">
        <div>
            <div class="field"><b>Fund Cluster :</b><b class="line"></b></div>
            <div class="field"><b>Funds Available :</b><b class="line"></b></div>
            @include('partials.print-signature', ['name' => $appSettings['chief_accountant']])
            <div class="center">Signature over Printed Name of Chief Accountant/Head of Accounting Division/Unit</div>
        </div>
        <div>
            <div class="field"><b>ORS/BURS No. :</b><b class="line"></b></div>
            <div class="field"><b>Date of the ORS/BURS:</b><b class="line"></b></div>
            <div class="field"><b>Amount :</b><b class="line"></b></div>
        </div>
    </div>
@endsection
