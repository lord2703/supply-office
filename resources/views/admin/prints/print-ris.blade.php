<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $printRis->ris_no }} — Requisition & Issue Slip</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/print-common.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/print-ris.css') }}">
</head>
<body>

    <div class="print-header">
        <img src="{{ asset('images/ua-logo.png') }}" alt="University of Antique logo" class="print-logo">
        <h2>University of Antique — Tario-Lim Memorial Campus</h2>
        <h3>REQUISITION AND ISSUE SLIP</h3>
        <p>Supply Management Office</p>
    </div>
    <div class="print-meta-grid">
        <div><span>RIS No.:</span> {{ $printRis->ris_no }}</div>
        <div><span>Date:</span> {{ $printRis->created_at->format('F d, Y') }}</div>
        <div><span>Requested By:</span> {{ $printRis->requestedBy->name ?? '—' }}</div>
        <div><span>Status:</span> {{ ucfirst($printRis->status) }}</div>
        <div><span>Issued By:</span> {{ $printRis->issuedBy->name ?? '—' }}</div>
    </div>
    <table class="print-table">
        <thead>
            <tr>
                <th>#</th><th>Item</th><th>Unit</th>
                <th>Qty Requested</th><th>Qty Issued</th><th>Purpose</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $printRis->inventoryItem->name ?? '—' }}</td>
                <td>{{ $printRis->inventoryItem->unit ?? '—' }}</td>
                <td>{{ $printRis->quantity_requested }}</td>
                <td>{{ $printRis->quantity_issued ?? '—' }}</td>
                <td>{{ $printRis->purpose }}</td>
            </tr>
        </tbody>
    </table>
    @if($printRis->remarks)
    <div class="print-remarks"><strong>Remarks:</strong> {{ $printRis->remarks }}</div>
    @endif
    <div class="print-signatories">
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printRis->requestedBy->name ?? '___________________' }}</p>
            <small>Requested By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printRis->issuedBy->name ?? '___________________' }}</p>
            <small>Issued By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>___________________</p>
            <small>Received By</small>
        </div>
    </div>
    <div class="print-footer">
        <p>Generated: {{ now()->format('F d, Y h:i A') }} by {{ Auth::user()->name }}</p>
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>
